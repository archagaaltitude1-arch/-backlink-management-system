<?php

namespace Tests\Feature;

use App\Models\CreditPackage;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use App\Notifications\OrderPlacedNotification;
use App\Notifications\PaidOrderAwaitingApproval;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class StripeCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.stripe.secret' => 'sk_test_fake',
            'services.stripe.webhook_secret' => 'whsec_test_fake',
        ]);
        $this->fakeStripeSessions(['https://api.stripe.com/v1/checkout/sessions' => Http::response([
            'id' => 'cs_test_order',
            'url' => 'https://checkout.stripe.com/c/pay/cs_test_order',
        ])]);
    }

    /**
     * @param  array<string, mixed>  $stubs
     */
    private function fakeStripeSessions(array $stubs): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake($stubs);
    }

    public function test_paid_checkout_is_confirmed_only_after_stripe_verifies_the_session(): void
    {
        Notification::fake();
        $customer = User::factory()->create();
        $admin = User::factory()->create([
            'role_id' => Role::query()->firstOrCreate(['role_name' => 'Admin'], ['permissions' => []])->id,
            'status' => 'active',
            'account_type' => 'admin',
        ]);
        $order = $customer->orders()->create([
            'order_number' => 'BM-STRIPE-ORDER', 'session_id' => 'stripe-order',
            'total_amount' => 108, 'discount_amount' => 12,
        ]);

        $this->actingAs($customer)->post(route('orders.payment.process', $order))
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_order');

        $payment = $order->payments()->firstOrFail();
        $this->assertSame(route('stripe.checkout.return').'?session_id={CHECKOUT_SESSION_ID}', $payment->metadata['success_url']);
        $this->assertSame('cs_test_order', $payment->metadata['stripe_session_id']);
        $this->post(route('orders.payment.process', $order))->assertRedirect();
        $this->assertDatabaseCount('payments', 1);
        Http::assertSent(fn ($request) => $request['line_items'][0]['price_data']['unit_amount'] === 10800
            && $request['success_url'] === route('stripe.checkout.return').'?session_id={CHECKOUT_SESSION_ID}'
            && $request->hasHeader('Idempotency-Key', $payment->transaction_id));
        $this->get(route('orders.thanks', $order))->assertRedirect(route('orders.payment', $order));
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'payment_status' => 'pending']);
        $this->assertDatabaseCount('invoices', 0);

        $this->fakeStripeSessions([
            'https://api.stripe.com/v1/checkout/sessions/cs_test_order' => Http::response([
                'id' => 'cs_test_order',
                'client_reference_id' => $payment->transaction_id,
                'mode' => 'payment',
                'status' => 'open',
                'payment_status' => 'unpaid',
                'currency' => 'usd',
                'amount_total' => 10800,
            ]),
        ]);
        $this->get(route('stripe.checkout.return', ['session_id' => 'cs_test_order']))
            ->assertRedirect(route('orders.payment', $order))
            ->assertSessionHasErrors('payment');
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'pending']);

        $this->fakeStripeSessions([
            'https://api.stripe.com/v1/checkout/sessions/cs_test_order' => Http::response([
                'id' => 'cs_test_order',
                'client_reference_id' => $payment->transaction_id,
                'mode' => 'payment',
                'status' => 'complete',
                'payment_status' => 'paid',
                'currency' => 'usd',
                'amount_total' => 1,
            ]),
        ]);
        $this->get(route('stripe.checkout.return', ['session_id' => 'cs_test_order']))->assertUnprocessable();
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'pending']);

        $this->fakeStripeSessions([
            'https://api.stripe.com/v1/checkout/sessions/cs_test_order' => Http::response([
                'id' => 'cs_test_order',
                'client_reference_id' => $payment->transaction_id,
                'mode' => 'payment',
                'status' => 'complete',
                'payment_status' => 'paid',
                'currency' => 'usd',
                'amount_total' => 10800,
                'payment_intent' => 'pi_test_order',
            ]),
        ]);
        $this->get(route('stripe.checkout.return', ['session_id' => 'cs_test_order']))
            ->assertRedirect(route('orders.thanks', $order));
        $this->get(route('stripe.checkout.return', ['session_id' => 'cs_test_order']))
            ->assertRedirect(route('orders.thanks', $order));

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'payment_status' => 'paid', 'order_status' => 'awaiting_approval']);
        $this->assertDatabaseCount('invoices', 1);
        $this->get(route('orders.thanks', $order))
            ->assertOk()
            ->assertSee('Thank you', false)
            ->assertSee('Download invoice', false);
        $this->assertDatabaseMissing('coupons', ['reward_order_id' => $order->id]);
        Notification::assertSentToTimes($customer, OrderPlacedNotification::class, 1);
        Notification::assertSentToTimes($admin, PaidOrderAwaitingApproval::class, 1);

        $this->actingAs($admin)->post(route('admin.orders.approve', $order))->assertRedirect();
        $this->post(route('admin.orders.approve', $order))->assertSessionHas('error');

        Notification::assertSentToTimes($customer, OrderPlacedNotification::class, 1);
        Notification::assertSentTo($customer, OrderPlacedNotification::class, function (OrderPlacedNotification $notice) use ($customer, $order, $payment): bool {
            $mail = $notice->toMail($customer);
            $html = view($mail->view['html'], $mail->viewData)->render();
            $text = view($mail->view['text'], $mail->viewData)->render();
            $body = $html.' '.$text;
            $receipt = $mail->rawAttachments[0];

            $this->assertStringNotContainsString('Laravel', $body);
            $this->assertStringNotContainsString('View your order', $body);
            $this->assertStringNotContainsString('Go to your dashboard', $body);
            $this->assertStringNotContainsString('<a href=', $html);

            $this->assertStringNotContainsString('THANKYOU-', $body);
            $this->assertStringNotContainsString('ORDER-', $body);
            $this->assertStringContainsString($payment->transaction_id, $body);
            $invoice = $order->invoice()->firstOrFail();
            $document = view('orders.invoice', ['invoice' => $invoice, 'payment' => $payment])->render();

            $this->assertSame($invoice->invoice_number.'.pdf', $receipt['name']);
            $this->assertSame('application/pdf', $receipt['options']['mime']);
            $this->assertStringStartsWith('%PDF', $receipt['data']);
            $this->assertStringContainsString('Linkora Digital Solutions (Pvt) Ltd', $document);
            $this->assertStringContainsString('45, Kandy Road, Colombo 07, Sri Lanka', $document);
            $this->assertStringContainsString('Colombo, Western Province, 00700', $document);
            $this->assertStringContainsString('Sri Lanka', $document);
            $this->assertStringContainsString($order->order_number, $document);
            $this->assertStringContainsString($payment->transaction_id, $document);

            return true;
        });
    }

    public function test_stripe_credits_are_added_once_after_confirmation(): void
    {
        $customer = User::factory()->create();
        $package = CreditPackage::create(['name' => 'Starter credits', 'credits' => 100, 'price' => 29, 'is_active' => true]);

        $this->actingAs($customer)->postJson(route('api.wallet.purchase', $package))
            ->assertOk()->assertJsonPath('data.checkout_url', 'https://checkout.stripe.com/c/pay/cs_test_order');
        $payment = $customer->payments()->firstOrFail();
        $this->assertDatabaseCount('credit_transactions', 0);

        $this->fakeStripeSessions([
            'https://api.stripe.com/v1/checkout/sessions/cs_test_order' => Http::response([
                'id' => 'cs_test_order',
                'client_reference_id' => $payment->transaction_id,
                'mode' => 'payment',
                'status' => 'complete',
                'payment_status' => 'paid',
                'currency' => 'usd',
                'amount_total' => 2900,
                'payment_intent' => 'pi_test_credits',
            ]),
        ]);
        $this->get(route('stripe.checkout.return', ['session_id' => 'cs_test_order']))
            ->assertRedirect(route('customer.wallet'));
        $this->get(route('stripe.checkout.return', ['session_id' => 'cs_test_order']))
            ->assertRedirect(route('customer.wallet'));

        $this->assertDatabaseHas('wallets', ['customer_id' => $customer->id, 'available_balance' => 100]);
        $this->assertDatabaseCount('credit_transactions', 1);
    }

    public function test_a_signed_webhook_can_confirm_the_same_checkout_later(): void
    {
        Notification::fake();
        $customer = User::factory()->create();
        $order = $customer->orders()->create([
            'order_number' => 'BM-STRIPE-HOOK',
            'session_id' => 'stripe-hook',
            'total_amount' => 40,
        ]);

        $this->actingAs($customer)->post(route('orders.payment.process', $order))->assertRedirect();
        $payment = $order->payments()->firstOrFail();
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'payment_status' => 'pending']);

        $this->webhook($payment, 4000)->assertNoContent();
        $this->webhook($payment, 4000)->assertNoContent();

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'payment_status' => 'paid', 'order_status' => 'awaiting_approval']);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('payments', 1);
        Notification::assertSentToTimes($customer, OrderPlacedNotification::class, 1);
    }

    public function test_checkout_stays_unpaid_until_stripe_is_configured(): void
    {
        config([
            'services.stripe.secret' => null,
            'services.stripe.webhook_secret' => null,
        ]);
        $customer = User::factory()->create();
        $order = $customer->orders()->create([
            'order_number' => 'BM-NO-STRIPE',
            'session_id' => 'no-stripe',
            'total_amount' => 35.10,
            'payment_status' => 'pending',
            'order_status' => 'pending',
        ]);

        $this->actingAs($customer)->get(route('orders.payment', $order))
            ->assertOk()
            ->assertSee('Stripe checkout is currently unavailable')
            ->assertDontSee('Pay with dummy gateway')
            ->assertDontSee('Pay with Stripe');

        $this->post(route('orders.payment.process', $order))
            ->assertSessionHasErrors('payment');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'pending',
        ]);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_a_live_site_does_not_offer_a_dummy_gateway_when_stripe_is_missing(): void
    {
        $this->app['env'] = 'production';
        config([
            'services.stripe.secret' => null,
            'services.stripe.webhook_secret' => null,
        ]);
        $customer = User::factory()->create();
        $order = $customer->orders()->create([
            'order_number' => 'BM-LIVE-STRIPE',
            'session_id' => 'live-stripe',
            'total_amount' => 40,
            'payment_status' => 'pending',
            'order_status' => 'pending',
        ]);

        $this->actingAs($customer)->get(route('orders.payment', $order))
            ->assertOk()
            ->assertSee('Stripe checkout is currently unavailable')
            ->assertDontSee('Pay with dummy gateway');

        $this->withHeaders([
            'X-Backlink-Spa' => '1',
            'Accept' => 'text/html, application/json',
        ])->get(route('orders.payment', $order))
            ->assertOk()
            ->assertJsonPath('payments.stripe', false)
            ->assertJsonMissingPath('payments.demo');
    }

    public function test_a_charge_below_fifty_cents_stays_pending_and_explains_the_minimum(): void
    {
        $customer = User::factory()->create();
        $order = $customer->orders()->create([
            'order_number' => 'BM-STRIPE-SMALL',
            'session_id' => 'stripe-small',
            'total_amount' => 0.01,
        ]);

        $this->actingAs($customer)
            ->from(route('orders.payment', $order))
            ->post(route('orders.payment.process', $order))
            ->assertRedirect(route('orders.payment', $order))
            ->assertSessionHasErrors([
                'payment' => 'Stripe requires a payment of at least $0.50 USD. This charge is $0.01.',
            ]);

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'payment_status' => 'pending']);
        $this->assertDatabaseMissing('payments', ['order_id' => $order->id, 'status' => 'successful']);
    }

    public function test_payment_pages_offer_only_stripe_checkout(): void
    {
        config(['services.stripe.webhook_secret' => null]);
        $customer = User::factory()->create();
        $order = $customer->orders()->create([
            'order_number' => 'BM-STRIPE-ONLY', 'session_id' => 'stripe-only', 'total_amount' => 100,
        ]);
        $package = CreditPackage::create(['name' => 'Starter credits', 'credits' => 100, 'price' => 29, 'is_active' => true]);

        $this->actingAs($customer)->get(route('orders.payment', $order))
            ->assertOk()->assertSee('Pay with Stripe')->assertDontSee('Pay with dummy gateway');
        $this->get(route('customer.wallet'))
            ->assertOk()->assertSee('Buy with Stripe')->assertDontSee('Buy with dummy gateway');

        $this->post(route('orders.payment.process', $order))
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_order');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'payment_status' => 'pending']);

        $this->post(route('customer.wallet.purchase', $package))
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_order');
        $this->assertDatabaseHas('payments', [
            'customer_id' => $customer->id, 'credit_package_id' => $package->id, 'gateway' => 'stripe', 'status' => 'pending',
        ]);
        $this->assertDatabaseCount('credit_transactions', 0);
    }

    public function test_expired_checkout_can_be_retried_with_a_new_payment_reference(): void
    {
        $customer = User::factory()->create();
        $order = $customer->orders()->create([
            'order_number' => 'BM-STRIPE-RETRY', 'session_id' => 'stripe-retry', 'total_amount' => 100,
        ]);

        $this->actingAs($customer)->post(route('orders.payment.process', $order))->assertRedirect();
        $expired = $order->payments()->firstOrFail();
        $this->webhook($expired, 10000, event: 'checkout.session.expired')->assertNoContent();
        $this->assertDatabaseHas('payments', ['id' => $expired->id, 'status' => 'failed']);

        $this->post(route('orders.payment.process', $order))->assertRedirect();
        $retry = $order->payments()->where('status', 'pending')->firstOrFail();
        $this->assertNotSame($expired->transaction_id, $retry->transaction_id);
        $this->webhook($expired, 10000, event: 'checkout.session.expired')->assertNoContent();
        $this->assertDatabaseHas('payments', ['id' => $retry->id, 'status' => 'pending']);
    }

    private function webhook(Payment $payment, int $amount, bool $valid = true, string $event = 'checkout.session.completed'): TestResponse
    {
        $body = json_encode(['type' => $event, 'data' => ['object' => [
            'id' => 'cs_test_order', 'client_reference_id' => $payment->transaction_id,
            'mode' => 'payment', 'status' => 'complete', 'payment_status' => 'paid',
            'currency' => 'usd', 'amount_total' => $amount,
        ]]], JSON_THROW_ON_ERROR);
        $timestamp = now()->timestamp;
        $signature = hash_hmac('sha256', $timestamp.'.'.$body, $valid ? 'whsec_test_fake' : 'wrong-secret');

        return $this->call('POST', route('stripe.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
        ], $body);
    }
}
