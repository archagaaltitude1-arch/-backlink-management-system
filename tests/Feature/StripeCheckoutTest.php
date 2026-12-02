<?php

namespace Tests\Feature;

use App\Models\CreditPackage;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use App\Notifications\OrderPlacedNotification;
use App\Notifications\PaidOrderAwaitingApproval;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            'services.stripe.demo' => false,
            'services.stripe.secret' => 'sk_test_fake',
            'services.stripe.webhook_secret' => 'whsec_test_fake',
        ]);
        Http::preventStrayRequests();
        Http::fake(['https://api.stripe.com/v1/checkout/sessions' => Http::response([
            'id' => 'cs_test_order',
            'url' => 'https://checkout.stripe.com/c/pay/cs_test_order',
        ])]);
    }

    public function test_paid_stripe_order_is_confirmed_only_once_after_a_valid_webhook(): void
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

        $this->actingAs($customer)->post(route('orders.payment.process', $order), [
            'payment_method' => 'demo_card', 'demo_result' => 'success', 'amount' => 1,
        ])->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_order');

        $payment = $order->payments()->firstOrFail();
        $this->assertSame(route('orders.thanks', $order).'?stripe=returned', $payment->metadata['success_url']);
        $this->post(route('orders.payment.process', $order))->assertRedirect();
        $this->assertDatabaseCount('payments', 1);
        Http::assertSent(fn ($request) => $request['line_items'][0]['price_data']['unit_amount'] === 10800
            && $request->hasHeader('Idempotency-Key', $payment->transaction_id));
        $this->get(route('orders.thanks', [$order, 'stripe' => 'returned']))
            ->assertOk()
            ->assertSee('Waiting for Stripe to confirm payment', false)
            ->assertDontSee('Download invoice', false);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'payment_status' => 'pending']);
        $this->assertDatabaseCount('invoices', 0);

        $this->webhook($payment, 10800, false)->assertBadRequest();
        $this->webhook($payment, 1)->assertUnprocessable();
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'pending']);
        $this->webhook($payment, 10800)->assertNoContent();
        $this->webhook($payment, 10800)->assertNoContent();

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'payment_status' => 'paid', 'order_status' => 'awaiting_approval']);
        $this->assertDatabaseCount('invoices', 1);
        $this->get(route('orders.thanks', $order))
            ->assertOk()
            ->assertSee('Thank you', false)
            ->assertSee('Download invoice', false);
        $this->assertDatabaseMissing('coupons', ['reward_order_id' => $order->id]);
        Notification::assertNotSentTo($customer, OrderPlacedNotification::class);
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

        $this->webhook($payment, 2900)->assertNoContent();
        $this->webhook($payment, 2900)->assertNoContent();

        $this->assertDatabaseHas('wallets', ['customer_id' => $customer->id, 'available_balance' => 100]);
        $this->assertDatabaseCount('credit_transactions', 1);
    }

    public function test_dummy_gateway_completes_an_order_until_stripe_is_configured(): void
    {
        config([
            'services.stripe.demo' => false,
            'services.stripe.secret' => null,
            'services.stripe.webhook_secret' => null,
        ]);
        $customer = User::factory()->create();
        $order = $customer->orders()->create([
            'order_number' => 'BM-DUMMY-0001',
            'session_id' => 'dummy-gateway',
            'total_amount' => 35.10,
            'payment_status' => 'pending',
            'order_status' => 'pending',
        ]);

        $this->actingAs($customer)->get(route('orders.payment', $order))
            ->assertOk()
            ->assertSee('Pay with dummy gateway')
            ->assertDontSee('Stripe checkout is currently unavailable');

        $this->withHeaders([
            'X-Backlink-Spa' => '1',
            'Accept' => 'text/html, application/json',
        ])->post(route('orders.payment.process', $order), [
            'payment_method' => 'demo_card',
            'demo_result' => 'success',
        ])->assertOk()
            ->assertJsonPath('external', false)
            ->assertJsonPath('redirect', '/orders/'.$order->id.'/thanks');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'paid',
            'order_status' => 'awaiting_approval',
        ]);
    }

    public function test_a_live_site_offers_the_dummy_gateway_until_stripe_is_configured(): void
    {
        $this->app['env'] = 'production';
        config([
            'services.stripe.demo' => false,
            'services.stripe.secret' => null,
            'services.stripe.webhook_secret' => null,
        ]);
        $customer = User::factory()->create();
        $order = $customer->orders()->create([
            'order_number' => 'BM-LIVE-DUMMY',
            'session_id' => 'live-dummy',
            'total_amount' => 40,
            'payment_status' => 'pending',
            'order_status' => 'pending',
        ]);

        $this->actingAs($customer)->get(route('orders.payment', $order))
            ->assertOk()
            ->assertSee('Pay with dummy gateway')
            ->assertDontSee('Stripe checkout is currently unavailable');

        $this->withHeaders([
            'X-Backlink-Spa' => '1',
            'Accept' => 'text/html, application/json',
        ])->get(route('orders.payment', $order))
            ->assertOk()
            ->assertJsonPath('payments.demo', true);
    }

    public function test_customer_can_choose_stripe_while_demo_payments_are_enabled(): void
    {
        config(['services.stripe.demo' => true]);
        $customer = User::factory()->create();
        $order = $customer->orders()->create([
            'order_number' => 'BM-STRIPE-CHOICE', 'session_id' => 'stripe-choice', 'total_amount' => 100,
        ]);
        $package = CreditPackage::create(['name' => 'Starter credits', 'credits' => 100, 'price' => 29, 'is_active' => true]);

        $this->actingAs($customer)->get(route('orders.payment', $order))
            ->assertOk()->assertSee('Pay with Stripe')->assertSee('Pay with dummy gateway');
        $this->get(route('customer.wallet'))
            ->assertOk()->assertSee('Buy with Stripe')->assertSee('Buy with dummy gateway');

        $this->post(route('orders.payment.process', $order), ['payment_method' => 'stripe'])
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_order');
        $this->postJson(route('orders.payment.process', $order), [
            'payment_method' => 'demo_card', 'demo_result' => 'success',
        ])->assertUnprocessable()->assertJsonValidationErrors('payment');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'payment_status' => 'pending']);

        $this->post(route('customer.wallet.purchase', $package), ['payment_method' => 'stripe'])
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
