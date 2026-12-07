<?php

namespace Tests\Feature;

use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StripeSavedCardsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.stripe.secret' => 'sk_test_fake',
            'services.stripe.webhook_secret' => 'whsec_test_fake',
        ]);
    }

    public function test_guests_cannot_save_a_card(): void
    {
        $this->post(route('customer.payment-methods.store'))
            ->assertRedirect('/login');
    }

    public function test_cards_cannot_be_typed_in_when_stripe_is_unavailable(): void
    {
        config(['services.stripe.secret' => null]);
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('customer.payment-methods'))
            ->assertOk()
            ->assertSee('Stripe checkout is currently unavailable.')
            ->assertDontSee('Add demo method')
            ->assertDontSee('Continue to Stripe')
            ->assertDontSee('Last four digits');

        $this->from(route('customer.payment-methods'))
            ->post(route('customer.payment-methods.store'))
            ->assertRedirect(route('customer.payment-methods'))
            ->assertSessionHasErrors(['payment' => 'Stripe checkout is currently unavailable.']);

        $this->assertDatabaseCount('payment_methods', 0);
    }

    public function test_a_card_is_saved_from_stripe_without_storing_the_full_number(): void
    {
        $customer = User::factory()->create();
        $this->fakeStripe($customer);

        $this->actingAs($customer)
            ->get(route('customer.payment-methods'))
            ->assertOk()
            ->assertSee('Continue to Stripe')
            ->assertSee('Cards are saved with Stripe')
            ->assertDontSee('Add demo method')
            ->assertDontSee('Last four digits');

        $this->post(route('customer.payment-methods.store'))
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_setup');

        $this->assertSame('cus_test_saved', $customer->fresh()->stripe_customer_id);
        Http::assertSent(fn ($request): bool => $request->url() === 'https://api.stripe.com/v1/checkout/sessions'
            && $request['mode'] === 'setup'
            && $request['customer'] === 'cus_test_saved'
            && $request['client_reference_id'] === 'card-setup-'.$customer->id);

        $this->get(route('stripe.setup.return', ['session_id' => 'cs_test_setup']))
            ->assertRedirect(route('customer.payment-methods'))
            ->assertSessionHas('success', 'Card saved with Stripe.');

        $this->assertDatabaseHas('payment_methods', [
            'customer_id' => $customer->id,
            'brand' => 'visa',
            'last_four' => '4242',
            'exp_month' => 12,
            'exp_year' => 2028,
            'token_reference' => 'pm_test_visa',
            'is_default' => true,
        ]);
        $this->assertSame(0, PaymentMethod::query()->where('last_four', 'like', '%4242424242424242%')->count());

        $order = $customer->orders()->create([
            'order_number' => 'BM-SAVED-CARD',
            'session_id' => 'saved-card-order',
            'total_amount' => 40,
        ]);
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_order',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_order',
            ]),
        ]);

        $this->post(route('orders.payment.process', $order))
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_order');
        Http::assertSent(fn ($request): bool => $request->url() === 'https://api.stripe.com/v1/checkout/sessions'
            && $request['mode'] === 'payment'
            && $request['customer'] === 'cus_test_saved'
            && ($request['saved_payment_method_options']['payment_method_save'] ?? null) === 'enabled');
    }

    public function test_an_unconfirmed_stripe_session_does_not_save_a_card(): void
    {
        $customer = User::factory()->create(['stripe_customer_id' => 'cus_test_saved']);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions/cs_test_open' => Http::response([
                'id' => 'cs_test_open',
                'mode' => 'setup',
                'status' => 'open',
                'customer' => 'cus_test_saved',
                'client_reference_id' => 'card-setup-'.$customer->id,
                'setup_intent' => 'seti_test_card',
            ]),
        ]);

        $this->actingAs($customer)
            ->get(route('stripe.setup.return', ['session_id' => 'cs_test_open']))
            ->assertRedirect(route('customer.payment-methods'))
            ->assertSessionHasErrors(['payment' => 'Stripe could not save this card.']);

        $this->assertDatabaseCount('payment_methods', 0);
    }

    public function test_a_customer_cannot_remove_another_customers_card(): void
    {
        $owner = User::factory()->create(['stripe_customer_id' => 'cus_owner']);
        $card = $owner->paymentMethods()->create([
            'label' => 'Visa ending in 4242',
            'brand' => 'visa',
            'last_four' => '4242',
            'token_reference' => 'pm_owner_card',
            'is_default' => true,
        ]);

        $this->actingAs(User::factory()->create())
            ->delete(route('customer.payment-methods.destroy', $card))
            ->assertNotFound();

        $this->assertModelExists($card);
    }

    public function test_removing_a_card_detaches_it_in_stripe(): void
    {
        $customer = User::factory()->create(['stripe_customer_id' => 'cus_test_saved']);
        $card = $customer->paymentMethods()->create([
            'label' => 'Visa ending in 4242',
            'brand' => 'visa',
            'last_four' => '4242',
            'exp_month' => 12,
            'exp_year' => 2028,
            'token_reference' => 'pm_test_visa',
            'is_default' => true,
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.stripe.com/v1/payment_methods/pm_test_visa/detach' => Http::response(['id' => 'pm_test_visa', 'customer' => null]),
        ]);

        $this->actingAs($customer)
            ->delete(route('customer.payment-methods.destroy', $card))
            ->assertRedirect();

        $this->assertModelMissing($card);
        Http::assertSent(fn ($request): bool => $request->url() === 'https://api.stripe.com/v1/payment_methods/pm_test_visa/detach');
    }

    public function test_saved_cards_can_be_chosen_as_the_default(): void
    {
        $customer = User::factory()->create(['stripe_customer_id' => 'cus_test_saved']);
        $first = $customer->paymentMethods()->create([
            'label' => 'Visa ending in 4242',
            'brand' => 'visa',
            'last_four' => '4242',
            'token_reference' => 'pm_test_visa',
            'is_default' => true,
        ]);
        $second = $customer->paymentMethods()->create([
            'label' => 'Mastercard ending in 4444',
            'brand' => 'mastercard',
            'last_four' => '4444',
            'token_reference' => 'pm_test_mastercard',
            'is_default' => false,
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.stripe.com/v1/customers/cus_test_saved' => Http::response(['id' => 'cus_test_saved']),
        ]);

        $this->actingAs($customer)
            ->post(route('customer.payment-methods.default', $second))
            ->assertRedirect()
            ->assertSessionHas('success', 'Default card updated.');

        $this->assertFalse($first->fresh()->is_default);
        $this->assertTrue($second->fresh()->is_default);
        Http::assertSent(fn ($request): bool => $request->url() === 'https://api.stripe.com/v1/customers/cus_test_saved'
            && ($request['invoice_settings']['default_payment_method'] ?? null) === 'pm_test_mastercard');
    }

    private function fakeStripe(User $customer): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://api.stripe.com/v1/customers' => Http::response(['id' => 'cus_test_saved']),
            'https://api.stripe.com/v1/customers/cus_test_saved' => Http::response(['id' => 'cus_test_saved']),
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_setup',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_setup',
            ]),
            'https://api.stripe.com/v1/checkout/sessions/cs_test_setup' => Http::response([
                'id' => 'cs_test_setup',
                'mode' => 'setup',
                'status' => 'complete',
                'customer' => 'cus_test_saved',
                'client_reference_id' => 'card-setup-'.$customer->id,
                'setup_intent' => 'seti_test_card',
            ]),
            'https://api.stripe.com/v1/setup_intents/seti_test_card*' => Http::response([
                'id' => 'seti_test_card',
                'status' => 'succeeded',
                'customer' => 'cus_test_saved',
                'payment_method' => [
                    'id' => 'pm_test_visa',
                    'customer' => 'cus_test_saved',
                    'card' => [
                        'brand' => 'visa',
                        'last4' => '4242',
                        'exp_month' => 12,
                        'exp_year' => 2028,
                    ],
                ],
            ]),
        ]);
    }
}
