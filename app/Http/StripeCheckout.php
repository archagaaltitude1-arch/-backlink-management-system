<?php

namespace App\Http;

use App\Models\CreditPackage;
use App\Models\CreditTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Models\Wallet;
use App\Support\CustomerDiscounts;
use App\Support\OrderNotices;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class StripeCheckout
{
    public function __construct(
        private OrderNotices $orderNotices,
        private CustomerDiscounts $discounts,
    ) {}

    public static function isConfigured(): bool
    {
        return filled(config('services.stripe.secret'));
    }

    public function start(User $customer, Order|CreditPackage $purchase): ?string
    {
        if (! self::isConfigured()) {
            throw ValidationException::withMessages(['payment' => 'Stripe checkout is currently unavailable.']);
        }

        $payment = DB::transaction(function () use ($customer, $purchase): ?Payment {
            User::query()->lockForUpdate()->findOrFail($customer->id);
            $order = $purchase instanceof Order ? Order::query()->lockForUpdate()->findOrFail($purchase->id) : null;
            if ($order?->payment_status === 'paid') {
                return null;
            }

            if ($order instanceof Order) {
                $this->discounts->assertPayable($order, $customer);
            }

            $target = [
                'order_id' => $order?->id,
                'credit_package_id' => $purchase instanceof CreditPackage ? $purchase->id : null,
            ];
            $pending = $customer->payments()->where($target)->where('gateway', 'stripe')->where('status', 'pending')->first();
            if ($pending) {
                return $pending;
            }

            return $customer->payments()->create($target + [
                'transaction_id' => 'STRIPE-'.Str::uuid(),
                'amount' => $order ? $order->total_amount : $purchase->price,
                'payment_method' => 'Stripe Checkout',
                'gateway' => 'stripe',
                'status' => 'pending',
                'metadata' => [
                    'name' => $order ? 'Order '.$order->order_number : $purchase->name,
                    'credits' => $purchase instanceof CreditPackage ? $purchase->credits : null,
                    'success_url' => $this->successUrl(),
                    'cancel_url' => $order ? route('orders.payment', $order) : route('customer.wallet'),
                ],
            ]);
        });

        if ($payment === null) {
            return null;
        }

        if ($payment->created_at->lte(now()->subHours(23))) {
            throw ValidationException::withMessages(['payment' => 'Your previous checkout is still being reconciled. Please try again later.']);
        }

        $amount = $this->amountInCents($payment);
        if ($amount > 0 && $amount < 50) {
            throw ValidationException::withMessages([
                'payment' => 'Stripe requires a payment of at least $0.50 USD. This charge is $'.number_format((float) $payment->amount, 2).'.',
            ]);
        }

        $session = [
            'mode' => 'payment',
            'payment_method_types' => ['card'],
            'client_reference_id' => $payment->transaction_id,
            'success_url' => $payment->metadata['success_url'],
            'cancel_url' => $payment->metadata['cancel_url'],
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => 'usd',
                    'unit_amount' => $this->amountInCents($payment),
                    'product_data' => ['name' => $payment->metadata['name']],
                ],
            ]],
        ];
        $stripeCustomer = $customer->stripe_customer_id;
        if (is_string($stripeCustomer) && str_starts_with($stripeCustomer, 'cus_')) {
            $session['customer'] = $stripeCustomer;
            $session['saved_payment_method_options'] = [
                'payment_method_save' => 'enabled',
            ];
        }

        try {
            $response = $this->stripe()
                ->withHeaders(['Idempotency-Key' => $payment->transaction_id])
                ->asForm()
                ->post('https://api.stripe.com/v1/checkout/sessions', $session);
            $sessionId = $response->json('id');
            $url = $response->json('url');
            if ($response->successful()
                && is_string($sessionId)
                && str_starts_with($sessionId, 'cs_')
                && is_string($url)
                && str_starts_with($url, 'https://checkout.stripe.com/')) {
                $payment->update([
                    'metadata' => $payment->metadata + ['stripe_session_id' => $sessionId],
                ]);

                return $url;
            }
        } catch (ConnectionException $exception) {
            report($exception);
        }

        throw ValidationException::withMessages(['payment' => 'Unable to open Stripe Checkout. Please try again.']);
    }

    /**
     * Confirm a Checkout Session by reading it from Stripe.
     * The browser return alone does not mark a payment successful.
     */
    public function confirmReturn(User $customer, string $sessionId): Payment
    {
        $session = $this->retrieveSession($sessionId);
        $payment = $this->paymentForCustomer($customer, $session, $sessionId);

        if ($payment->status === 'successful') {
            return $payment;
        }

        $expectedStatus = $this->amountInCents($payment) === 0 ? 'no_payment_required' : 'paid';
        if (($session['payment_status'] ?? null) === $expectedStatus) {
            $this->handleSession('checkout.session.completed', $session);
            $payment->refresh();
        }

        return $payment;
    }

    /** @param array<string, mixed> $session */
    public function handleSession(string $event, array $session): void
    {
        $reference = $session['client_reference_id'] ?? null;
        if (! is_string($reference)) {
            return;
        }

        $confirmedPayment = DB::transaction(function () use ($event, $session, $reference): ?Payment {
            $payment = Payment::query()->where('gateway', 'stripe')->where('transaction_id', $reference)->lockForUpdate()->first();
            if (! $payment || $payment->status !== 'pending') {
                return null;
            }

            if ($event === 'checkout.session.expired') {
                $payment->update(['status' => 'failed']);
                if ($payment->order_id !== null) {
                    $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);
                    if ($order->payment_status !== 'paid') {
                        $order->update(['payment_status' => 'failed']);
                        $payment->customer->couponUsages()->where('order_id', $order->id)->delete();
                    }
                }

                return null;
            }

            $amount = $this->amountInCents($payment);
            $expectedStatus = $amount === 0 ? 'no_payment_required' : 'paid';
            if (($session['payment_status'] ?? null) !== $expectedStatus) {
                return null;
            }

            abort_unless(($session['mode'] ?? null) === 'payment'
                && ($session['status'] ?? null) === 'complete'
                && ($session['currency'] ?? null) === 'usd'
                && ($session['amount_total'] ?? null) === $amount
                && is_string($session['id'] ?? null), 422);

            $payment->update([
                'status' => 'successful',
                'paid_at' => now(),
                'metadata' => $payment->metadata + [
                    'stripe_session_id' => $session['id'],
                    'stripe_payment_intent' => $session['payment_intent'] ?? null,
                ],
            ]);

            if ($payment->order_id !== null) {
                $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);
                if ($order->payment_status !== 'paid') {
                    $order->reservePaymentCoupon($payment->customer);
                    $order->confirmPayment();

                    return $payment;
                }
            } elseif ((int) ($payment->metadata['credits'] ?? 0) > 0) {
                $wallet = Wallet::firstOrCreate(['customer_id' => $payment->customer_id]);
                $credits = (int) $payment->metadata['credits'];
                $wallet->increment('available_balance', $credits);
                CreditTransaction::create([
                    'wallet_id' => $wallet->id,
                    'payment_id' => $payment->id,
                    'transaction_type' => 'purchase',
                    'amount' => $credits,
                    'description' => $payment->metadata['name'].' credit package purchased',
                ]);
            }

            return null;
        });

        if ($confirmedPayment?->order !== null) {
            $order = $confirmedPayment->order;
            $this->orderNotices->paidOrderReceived($order);
            $this->orderNotices->orderConfirmed($order);
        }
    }

    public function startCardSetup(User $customer): string
    {
        if (! self::isConfigured()) {
            throw ValidationException::withMessages(['payment' => 'Stripe checkout is currently unavailable.']);
        }

        $customerId = $this->customerId($customer);

        try {
            $response = $this->stripe()->asForm()->post('https://api.stripe.com/v1/checkout/sessions', [
                'mode' => 'setup',
                'customer' => $customerId,
                'payment_method_types' => ['card'],
                'client_reference_id' => 'card-setup-'.$customer->id,
                'success_url' => route('stripe.setup.return').'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('customer.payment-methods'),
            ]);
        } catch (ConnectionException $exception) {
            report($exception);

            throw ValidationException::withMessages(['payment' => 'Unable to open Stripe Checkout. Please try again.']);
        }

        $sessionId = $response->json('id');
        $url = $response->json('url');
        if ($response->successful()
            && is_string($sessionId)
            && str_starts_with($sessionId, 'cs_')
            && is_string($url)
            && str_starts_with($url, 'https://checkout.stripe.com/')) {
            return $url;
        }

        throw ValidationException::withMessages(['payment' => 'Unable to open Stripe Checkout. Please try again.']);
    }

    public function confirmCardSetup(User $customer, string $sessionId): PaymentMethod
    {
        $session = $this->retrieveSession($sessionId);
        $customer->refresh();
        $customerId = $customer->stripe_customer_id;

        if (($session['mode'] ?? null) !== 'setup'
            || ($session['status'] ?? null) !== 'complete'
            || ! is_string($customerId)
            || ($session['customer'] ?? null) !== $customerId
            || ($session['client_reference_id'] ?? null) !== 'card-setup-'.$customer->id) {
            throw ValidationException::withMessages(['payment' => 'Stripe could not save this card.']);
        }

        $setupIntentId = $session['setup_intent'] ?? null;
        if (! is_string($setupIntentId) || preg_match('/\Aseti_[A-Za-z0-9_]+\z/', $setupIntentId) !== 1) {
            throw ValidationException::withMessages(['payment' => 'Stripe could not save this card.']);
        }

        try {
            $response = $this->stripe()->get('https://api.stripe.com/v1/setup_intents/'.$setupIntentId, [
                'expand' => ['payment_method'],
            ]);
        } catch (ConnectionException|RequestException $exception) {
            report($exception);

            throw ValidationException::withMessages(['payment' => 'Stripe could not save this card.']);
        }

        $intent = $response->json();
        $method = is_array($intent) ? ($intent['payment_method'] ?? null) : null;
        if (! $response->successful()
            || ! is_array($intent)
            || ($intent['status'] ?? null) !== 'succeeded'
            || ($intent['customer'] ?? null) !== $customerId
            || ! is_array($method)
            || ($method['customer'] ?? null) !== $customerId) {
            throw ValidationException::withMessages(['payment' => 'Stripe could not save this card.']);
        }

        $saved = $this->rememberCard($customer, $method);
        if (! $saved instanceof PaymentMethod) {
            throw ValidationException::withMessages(['payment' => 'Stripe could not save this card.']);
        }

        if (! $customer->paymentMethods()->where('is_default', true)->exists()) {
            $this->makeDefault($customer, $saved);
        }

        return $saved;
    }

    public function syncCards(User $customer): void
    {
        $customerId = $customer->stripe_customer_id;
        if (! self::isConfigured() || ! is_string($customerId) || ! str_starts_with($customerId, 'cus_')) {
            return;
        }

        try {
            $response = $this->stripe()->get('https://api.stripe.com/v1/customers/'.$customerId.'/payment_methods', [
                'type' => 'card',
                'limit' => 20,
            ]);
        } catch (ConnectionException|RequestException $exception) {
            report($exception);

            return;
        }

        $rows = $response->json('data');
        if (! $response->successful() || ! is_array($rows)) {
            return;
        }

        $kept = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $saved = $this->rememberCard($customer, $row);
            if ($saved instanceof PaymentMethod) {
                $kept[] = $saved->id;
            }
        }

        $stale = $customer->paymentMethods()->where('token_reference', 'like', 'pm_%');
        if ($kept !== []) {
            $stale->whereNotIn('id', $kept);
        }
        $stale->delete();

        if (! $customer->paymentMethods()->where('is_default', true)->exists()) {
            $next = $customer->paymentMethods()->latest()->first();
            if ($next instanceof PaymentMethod) {
                $next->update(['is_default' => true]);
            }
        }
    }

    public function makeDefault(User $customer, PaymentMethod $method): void
    {
        abort_unless($method->customer_id === $customer->id, 404);

        if (str_starts_with($method->token_reference, 'pm_') && self::isConfigured() && is_string($customer->stripe_customer_id) && str_starts_with($customer->stripe_customer_id, 'cus_')) {
            try {
                $response = $this->stripe()->asForm()->post('https://api.stripe.com/v1/customers/'.$customer->stripe_customer_id, [
                    'invoice_settings' => ['default_payment_method' => $method->token_reference],
                ]);
            } catch (ConnectionException $exception) {
                report($exception);

                throw ValidationException::withMessages(['payment' => 'Stripe could not update the default card.']);
            }

            if (! $response->successful()) {
                throw ValidationException::withMessages(['payment' => 'Stripe could not update the default card.']);
            }
        }

        $customer->paymentMethods()->whereKeyNot($method->id)->update(['is_default' => false]);
        $method->update(['is_default' => true]);
    }

    public function detachCard(User $customer, PaymentMethod $method): void
    {
        abort_unless($method->customer_id === $customer->id, 404);

        if (str_starts_with($method->token_reference, 'pm_') && self::isConfigured()) {
            try {
                $response = $this->stripe()->asForm()->post('https://api.stripe.com/v1/payment_methods/'.$method->token_reference.'/detach');
            } catch (ConnectionException $exception) {
                report($exception);

                throw ValidationException::withMessages(['payment' => 'Stripe could not remove this card. Please try again.']);
            }

            if ($response->status() >= 500) {
                throw ValidationException::withMessages(['payment' => 'Stripe could not remove this card. Please try again.']);
            }
        }

        $wasDefault = $method->is_default;
        $method->delete();

        if (! $wasDefault) {
            return;
        }

        $next = $customer->paymentMethods()->latest()->first();
        if (! $next instanceof PaymentMethod) {
            return;
        }

        try {
            $this->makeDefault($customer, $next);
        } catch (ValidationException $exception) {
            report($exception);
            $customer->paymentMethods()->whereKeyNot($next->id)->update(['is_default' => false]);
            $next->update(['is_default' => true]);
        }
    }

    public function customerId(User $customer): string
    {
        $customer->refresh();
        if (is_string($customer->stripe_customer_id) && str_starts_with($customer->stripe_customer_id, 'cus_')) {
            return $customer->stripe_customer_id;
        }

        try {
            $response = $this->stripe()->asForm()->post('https://api.stripe.com/v1/customers', [
                'email' => $customer->email,
                'name' => $customer->name,
                'metadata' => ['user_id' => (string) $customer->id],
            ]);
        } catch (ConnectionException $exception) {
            report($exception);

            throw ValidationException::withMessages(['payment' => 'Unable to open Stripe Checkout. Please try again.']);
        }

        $id = $response->json('id');
        if (! $response->successful() || ! is_string($id) || ! str_starts_with($id, 'cus_')) {
            throw ValidationException::withMessages(['payment' => 'Unable to open Stripe Checkout. Please try again.']);
        }

        User::query()->whereKey($customer->id)->whereNull('stripe_customer_id')->update(['stripe_customer_id' => $id]);
        $customer->refresh();

        return is_string($customer->stripe_customer_id) ? $customer->stripe_customer_id : $id;
    }

    /**
     * @param  array<string, mixed>  $method
     */
    private function rememberCard(User $customer, array $method): ?PaymentMethod
    {
        $id = $method['id'] ?? null;
        $card = $method['card'] ?? null;
        if (! is_string($id) || preg_match('/\Apm_[A-Za-z0-9_]+\z/', $id) !== 1 || ! is_array($card)) {
            return null;
        }

        if (($method['customer'] ?? null) !== null && ($method['customer'] ?? null) !== $customer->stripe_customer_id) {
            return null;
        }

        $last4 = $card['last4'] ?? null;
        if (! is_string($last4) && ! is_int($last4)) {
            return null;
        }

        $last4 = (string) $last4;
        if (preg_match('/\A\d{4}\z/', $last4) !== 1) {
            return null;
        }

        $brand = is_string($card['brand'] ?? null) ? $card['brand'] : 'card';

        return $customer->paymentMethods()->updateOrCreate(
            ['token_reference' => $id],
            [
                'label' => $this->cardLabel($brand, $last4),
                'brand' => $brand,
                'last_four' => $last4,
                'exp_month' => is_numeric($card['exp_month'] ?? null) ? (int) $card['exp_month'] : null,
                'exp_year' => is_numeric($card['exp_year'] ?? null) ? (int) $card['exp_year'] : null,
            ],
        );
    }

    private function cardLabel(string $brand, string $last4): string
    {
        $name = match ($brand) {
            'amex' => 'American Express',
            'mastercard' => 'Mastercard',
            'visa' => 'Visa',
            'diners' => 'Diners Club',
            'unionpay' => 'UnionPay',
            default => str($brand)->headline()->toString(),
        };

        return $name.' ending in '.$last4;
    }

    private function stripe(): PendingRequest
    {
        return Http::withToken((string) config('services.stripe.secret'))
            ->connectTimeout(3)
            ->timeout(12);
    }

    /**
     * @return array<string, mixed>
     */
    private function retrieveSession(string $sessionId): array
    {
        if (preg_match('/\Acs_[A-Za-z0-9_]+\z/', $sessionId) !== 1) {
            throw ValidationException::withMessages(['payment' => 'Stripe could not confirm this payment.']);
        }

        try {
            $response = Http::withToken((string) config('services.stripe.secret'))
                ->connectTimeout(3)
                ->timeout(12)
                ->retry([100, 500], 0, function (Throwable $exception): bool {
                    if ($exception instanceof ConnectionException) {
                        return true;
                    }

                    return $exception instanceof RequestException
                        && ($exception->response->serverError() || $exception->response->status() === 429);
                })
                ->get('https://api.stripe.com/v1/checkout/sessions/'.$sessionId);
        } catch (ConnectionException|RequestException $exception) {
            report($exception);

            throw ValidationException::withMessages(['payment' => 'Stripe could not confirm this payment.']);
        }

        $session = $response->json();
        if (! $response->successful() || ! is_array($session) || ($session['id'] ?? null) !== $sessionId) {
            throw ValidationException::withMessages(['payment' => 'Stripe could not confirm this payment.']);
        }

        return $session;
    }

    /**
     * @param  array<string, mixed>  $session
     */
    private function paymentForCustomer(User $customer, array $session, string $sessionId): Payment
    {
        $reference = $session['client_reference_id'] ?? null;
        $payment = is_string($reference)
            ? Payment::query()->where('gateway', 'stripe')->where('transaction_id', $reference)->first()
            : null;
        $storedSession = $payment instanceof Payment ? ($payment->metadata['stripe_session_id'] ?? null) : null;

        abort_unless($payment instanceof Payment
            && $payment->customer_id === $customer->id
            && (! is_string($storedSession) || $storedSession === '' || $storedSession === $sessionId), 404);

        return $payment;
    }

    private function successUrl(): string
    {
        return route('stripe.checkout.return').'?session_id={CHECKOUT_SESSION_ID}';
    }

    private function amountInCents(Payment $payment): int
    {
        return (int) str_replace('.', '', $payment->amount);
    }
}
