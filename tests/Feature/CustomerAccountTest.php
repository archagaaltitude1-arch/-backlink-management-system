<?php

namespace Tests\Feature;

use App\Mail\RegistrationCode;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_email_shows_the_code_without_a_local_link(): void
    {
        $mail = new RegistrationCode('123456', 'customer@example.test');

        $mail->assertSeeInHtml('123456');
        $mail->assertSeeInHtml('customer@example.test');
        $mail->assertSeeInText('123456');
        $mail->assertSeeInText('customer@example.test');
        $mail->assertDontSeeInHtml('localhost');
        $mail->assertDontSeeInText('localhost');
    }

    public function test_resending_replaces_the_registration_code(): void
    {
        $fields = [
            'name' => 'Taylor Customer',
            'email' => 'resend@example.test',
            'password' => 'CustomerPass123!',
            'password_confirmation' => 'CustomerPass123!',
        ];
        $first = $this->requestRegistrationCode($fields);

        $this->post(route('auth.register.resend'))
            ->assertRedirect(route('auth.register'));

        $codes = [];
        Mail::assertSent(RegistrationCode::class, function (RegistrationCode $mail) use (&$codes, $fields): bool {
            $codes[] = $mail->code;

            return $mail->hasTo($fields['email']) && $mail->email === $fields['email'];
        });

        $this->assertCount(2, $codes);
        $this->assertNotSame($first, $codes[1]);
        $this->post(route('auth.register.verify'), ['code' => $first])->assertSessionHasErrors('code');
        $this->post(route('auth.register.verify'), ['code' => $codes[1]])
            ->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_registration_creates_and_authenticates_a_customer(): void
    {
        $code = $this->requestRegistrationCode([
            'name' => 'Taylor Customer',
            'email' => 'taylor@example.test',
            'password' => 'CustomerPass123!',
            'password_confirmation' => 'CustomerPass123!',
        ]);

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'taylor@example.test']);

        $this->post(route('auth.register.verify'), ['code' => $code])
            ->assertRedirect(route('customer.dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'taylor@example.test',
            'account_type' => 'customer',
            'status' => 'active',
        ]);
        $this->assertNotNull(User::query()->where('email', 'taylor@example.test')->value('email_verified_at'));
    }

    public function test_a_wrong_registration_code_does_not_create_the_account(): void
    {
        $code = $this->requestRegistrationCode([
            'name' => 'Taylor Customer',
            'email' => 'taylor@example.test',
            'password' => 'CustomerPass123!',
            'password_confirmation' => 'CustomerPass123!',
        ]);

        $wrong = $code === '000000' ? '000001' : '000000';

        $this->post(route('auth.register.verify'), ['code' => $wrong])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'taylor@example.test']);
    }

    public function test_guest_is_redirected_to_login_from_the_customer_dashboard(): void
    {
        $this->get(route('customer.dashboard'))
            ->assertRedirect(route('auth.login'));
    }

    public function test_guest_root_shows_the_public_home_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Real, Traffic-Driven Websites', false);
    }

    public function test_spa_sign_in_reports_a_rejected_password(): void
    {
        $this->withHeaders([
            'X-Backlink-Spa' => '1',
            'Accept' => 'text/html, application/json',
        ])->post('/login', [
            'email' => 'missing@example.test',
            'password' => 'wrong-password',
        ])->assertOk()
            ->assertJsonPath('errors.email.0', 'The provided credentials do not match our records.');
    }

    public function test_spa_sign_up_reports_a_short_password(): void
    {
        $response = $this->withHeaders([
            'X-Backlink-Spa' => '1',
            'Accept' => 'text/html, application/json',
        ])->post('/register', [
            'name' => 'Taylor Customer',
            'email' => 'taylor@example.test',
            'password' => 'short',
            'password_confirmation' => 'short',
        ]);

        $response->assertOk();
        $this->assertNotEmpty($response->json('errors.password'));
    }

    public function test_guest_login_page_hides_customer_navigation(): void
    {
        $this->get(route('auth.login'))
            ->assertOk()
            ->assertDontSee('Dashboard')
            ->assertDontSee('Open navigation')
            ->assertDontSee('Testimonials', false)
            ->assertDontSee('Browse by country', false)
            ->assertDontSee('Browse by Country', false)
            ->assertDontSee('Operations workspace', false)
            ->assertDontSee('class="site-footer"', false);
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $order = Order::create([
            'order_number' => 'BM-20261110-OWNER1',
            'customer_id' => $owner->id,
            'session_id' => 'owner-session',
            'total_amount' => 100,
        ]);

        $this->actingAs($otherCustomer)
            ->get(route('orders.show', $order))
            ->assertNotFound();
    }

    public function test_a_customer_can_open_and_clear_only_their_notifications(): void
    {
        $customer = User::factory()->create();
        $other = User::factory()->create();
        $order = Order::create([
            'order_number' => 'BM-NOTE-0001',
            'customer_id' => $customer->id,
            'session_id' => 'notification-session',
            'total_amount' => 90,
        ]);
        $own = $customer->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'demo.order.update',
            'data' => ['title' => 'Backlink verified', 'message' => 'Your placement is live.', 'order_id' => $order->id],
        ]);
        $customer->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'demo.order.update',
            'data' => ['title' => 'Order in progress', 'message' => 'The placement is being prepared.'],
        ]);
        $foreign = $other->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'demo.order.update',
            'data' => ['title' => 'Private update', 'message' => 'This belongs to someone else.'],
        ]);

        $this->actingAs($customer)
            ->get(route('customer.notifications'))
            ->assertOk()
            ->assertSee('Backlink verified')
            ->assertSee('Mark all read')
            ->assertDontSee('Private update');

        $this->patch(route('customer.notifications.read', $foreign->id))
            ->assertNotFound();
        $this->assertNull($foreign->fresh()->read_at);

        $this->patch(route('customer.notifications.read', $own->id), ['open' => '1'])
            ->assertRedirect(route('orders.show', $order));
        $this->assertNotNull($own->fresh()->read_at);

        $this->patch(route('customer.notifications.read-all'))
            ->assertRedirect();
        $this->assertSame(0, $customer->fresh()->unreadNotifications()->count());
        $this->assertNull($foreign->fresh()->read_at);
    }

    public function test_customer_account_pages_render_for_an_authenticated_customer(): void
    {
        $customer = User::factory()->create();
        $this->actingAs($customer);

        foreach ([
            'customer.dashboard',
            'customer.services',
            'customer.websites',
            'customer.profile',
            'customer.wallet',
            'customer.payment-history',
            'customer.payment-methods',
            'customer.invoices',
            'customer.addresses',
            'customer.saved-websites',
            'customer.notifications',
            'customer.projects',
            'customer.backlinks',
            'customer.reports',
            'orders.cart',
            'orders.index',
        ] as $routeName) {
            $response = $this->get(route($routeName))->assertOk()->assertSee('aria-label="Customer account"', false);

            if ($routeName === 'customer.dashboard') {
                $response
                    ->assertSee('href="'.route('home').'"', false)
                    ->assertDontSee('Find Publisher Websites by Country', false)
                    ->assertDontSee('Browse by country', false)
                    ->assertDontSee('class="site-footer"', false)
                    ->assertDontSee('Operations workspace', false);
            }
        }
    }

    /**
     * @param  array{name: string, email: string, password: string, password_confirmation: string}  $fields
     */
    private function requestRegistrationCode(array $fields): string
    {
        Mail::fake();

        $this->post(route('auth.register.store'), $fields)
            ->assertRedirect(route('auth.register'));

        $code = '';
        Mail::assertSent(RegistrationCode::class, function (RegistrationCode $mail) use (&$code, $fields): bool {
            $code = $mail->code;

            return $mail->hasTo($fields['email']) && $mail->email === $fields['email'];
        });

        return $code;
    }
}
