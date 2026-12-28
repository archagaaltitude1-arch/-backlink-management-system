<?php

namespace Tests\Feature;

use App\Mail\CustomerWelcomeMail;
use App\Mail\RegistrationCode;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class CustomerWelcomeEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_welcome_email_includes_the_customer_name_and_dashboard_link(): void
    {
        $mail = new CustomerWelcomeMail(
            'Casey Customer',
            'casey@example.test',
            'https://linksbee.test/customer/dashboard',
        );

        $mail->assertSeeInHtml('Hello Casey Customer');
        $mail->assertSeeInHtml('casey@example.test');
        $mail->assertSeeInHtml('https://linksbee.test/customer/dashboard');
        $mail->assertSeeInHtml('The LinksBee team');
        $mail->assertSeeInText('Hello Casey Customer');
        $mail->assertSeeInText('casey@example.test');
        $mail->assertSeeInText('https://linksbee.test/customer/dashboard');
        $mail->assertSeeInText('The LinksBee team');
    }

    public function test_customer_login_sends_a_welcome_email_once(): void
    {
        Mail::fake();
        $customer = $this->customer();

        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'password',
        ])->assertRedirect(route('customer.dashboard'));

        Mail::assertSent(CustomerWelcomeMail::class, function (CustomerWelcomeMail $mail) use ($customer): bool {
            return $mail->hasTo($customer->email)
                && $mail->name === $customer->name
                && $mail->email === $customer->email
                && $mail->dashboardUrl === route('customer.dashboard');
        });
        $this->assertNotNull($customer->fresh()->welcome_email_sent_at);

        $this->post(route('auth.logout'));

        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'password',
        ])->assertRedirect(route('customer.dashboard'));

        Mail::assertSent(CustomerWelcomeMail::class, 1);
    }

    public function test_failed_customer_login_does_not_send_a_welcome_email(): void
    {
        Mail::fake();
        $customer = $this->customer();

        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        Mail::assertNothingSent();
        $this->assertNull($customer->fresh()->welcome_email_sent_at);
    }

    public function test_admin_login_does_not_send_a_customer_welcome_email(): void
    {
        Mail::fake();
        $this->seed(RolePermissionSeeder::class);
        $adminRole = Role::query()->where('role_name', 'Admin')->firstOrFail();
        User::query()->create([
            'name' => 'Aisha Rahman',
            'email' => 'admin@example.test',
            'password' => 'password-1',
            'role_id' => $adminRole->id,
            'status' => 'active',
        ]);

        $this->post('/admin/login', [
            'email' => 'admin@example.test',
            'password' => 'password-1',
        ])->assertRedirect(route('admin.dashboard'));

        Mail::assertNothingSent();
    }

    public function test_registration_sends_the_welcome_email_after_the_customer_reaches_the_dashboard(): void
    {
        Mail::fake();

        $this->post('/register', [
            'name' => 'Taylor Customer',
            'email' => 'taylor@example.test',
            'password' => 'CustomerPass123!',
            'password_confirmation' => 'CustomerPass123!',
        ])->assertRedirect(route('auth.register'));

        $code = null;
        Mail::assertSent(RegistrationCode::class, function (RegistrationCode $mail) use (&$code): bool {
            $code = $mail->code;

            return $mail->hasTo('taylor@example.test');
        });

        $this->post(route('auth.register.verify'), ['code' => $code])
            ->assertRedirect(route('customer.dashboard'));

        Mail::assertSent(CustomerWelcomeMail::class, function (CustomerWelcomeMail $mail): bool {
            return $mail->hasTo('taylor@example.test') && $mail->name === 'Taylor Customer';
        });
        $this->assertNotNull(User::query()->where('email', 'taylor@example.test')->value('welcome_email_sent_at'));
    }

    public function test_google_customer_login_sends_a_welcome_email(): void
    {
        Mail::fake();
        config(['services.google.client_id' => 'test-client', 'services.google.client_secret' => 'test-secret']);
        Http::preventStrayRequests();
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'test-access-token']),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'customer-subject',
                'email' => 'google@example.test',
                'email_verified' => true,
                'name' => 'Google Customer',
            ]),
        ]);

        $response = $this->get(route('auth.google'))->assertRedirect();
        parse_str((string) parse_url((string) $response->headers->get('Location'), PHP_URL_QUERY), $query);

        $this->get(route('auth.google.callback', ['state' => $query['state'], 'code' => 'test-code']))
            ->assertRedirect(route('customer.dashboard'));

        Mail::assertSent(CustomerWelcomeMail::class, function (CustomerWelcomeMail $mail): bool {
            return $mail->hasTo('google@example.test') && $mail->name === 'Google Customer';
        });
    }

    public function test_customer_login_still_succeeds_when_the_welcome_email_cannot_be_sent(): void
    {
        $customer = $this->customer();

        Mail::shouldReceive('to')
            ->once()
            ->with($customer->email)
            ->andThrow(new RuntimeException('SMTP unavailable'));

        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'password',
        ])->assertRedirect(route('customer.dashboard'));

        $this->assertAuthenticatedAs($customer);
        $this->assertNull($customer->fresh()->welcome_email_sent_at);
    }

    private function customer(): User
    {
        return User::factory()->create([
            'name' => 'Casey Customer',
            'email' => 'casey@example.test',
        ]);
    }
}
