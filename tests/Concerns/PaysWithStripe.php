<?php

namespace Tests\Concerns;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

trait PaysWithStripe
{
    protected function prepareStripeCheckout(): void
    {
        config([
            'services.stripe.secret' => 'sk_test_fake',
            'services.stripe.webhook_secret' => 'whsec_test_fake',
        ]);
        $this->fakeStripe([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_order',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_order',
            ]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $stubs
     */
    protected function fakeStripe(array $stubs): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake($stubs);
    }

    protected function payOrderThroughStripe(Order $order): Payment
    {
        $payment = $this->startStripePayment($order);
        $this->confirmStripePayment($payment)->assertRedirect(route('orders.thanks', $order));

        return $payment->fresh();
    }

    protected function startStripePayment(Order $order): Payment
    {
        $this->prepareStripeCheckout();
        $this->post(route('orders.payment.process', $order))
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_order');

        return $order->payments()->where('status', 'pending')->latest('id')->firstOrFail();
    }

    protected function abandonStripePayment(Order $order): void
    {
        $payment = $this->startStripePayment($order);
        $this->expireStripePayment($payment)->assertNoContent();
    }

    protected function confirmStripePayment(Payment $payment): TestResponse
    {
        $sessionId = is_string($payment->metadata['stripe_session_id'] ?? null)
            ? $payment->metadata['stripe_session_id']
            : 'cs_test_order';
        $this->fakeStripe([
            'https://api.stripe.com/v1/checkout/sessions/'.$sessionId => Http::response([
                'id' => $sessionId,
                'client_reference_id' => $payment->transaction_id,
                'mode' => 'payment',
                'status' => 'complete',
                'payment_status' => 'paid',
                'currency' => 'usd',
                'amount_total' => (int) str_replace('.', '', (string) $payment->amount),
                'payment_intent' => 'pi_test_order',
            ]),
        ]);

        return $this->get(route('stripe.checkout.return', ['session_id' => $sessionId]));
    }

    protected function expireStripePayment(Payment $payment): TestResponse
    {
        return $this->sendStripeWebhook($payment, 'checkout.session.expired');
    }

    protected function sendStripeWebhook(Payment $payment, string $event): TestResponse
    {
        $paid = $event === 'checkout.session.completed';
        $body = json_encode([
            'type' => $event,
            'data' => ['object' => [
                'id' => 'cs_test_order',
                'client_reference_id' => $payment->transaction_id,
                'mode' => 'payment',
                'status' => $paid ? 'complete' : 'expired',
                'payment_status' => $paid ? 'paid' : 'unpaid',
                'currency' => 'usd',
                'amount_total' => (int) str_replace('.', '', (string) $payment->amount),
            ]],
        ], JSON_THROW_ON_ERROR);
        $timestamp = now()->timestamp;
        $signature = hash_hmac('sha256', $timestamp.'.'.$body, (string) config('services.stripe.webhook_secret'));

        return $this->call('POST', route('stripe.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
        ], $body);
    }
}
