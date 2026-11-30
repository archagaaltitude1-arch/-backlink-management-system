@extends('layouts.admin')

@section('title', $order->order_number)

@section('content')
    <div class="space-y-6">
        @include('admin.niches.partials.alerts')
        @if ($errors->any())
            <p class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</p>
        @endif
        <section>
            <a href="{{ route('admin.orders') }}" class="text-xs font-semibold tracking-wider text-brand uppercase">Order Management</a>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold">{{ $order->order_number }}</h1>
                @include('admin.orders.partials.status', ['order' => $order])
            </div>
            @include('admin.orders.partials.customer-sequence', ['order' => $order, 'loyalty' => $loyalty])
            <p class="mt-1 text-sm text-navy/60">{{ (float) $order->discount_amount > 0 ? $order->discountLabel() : 'No coupon applied' }}</p>
        </section>
        @if ($order->payment_status !== 'paid' && $order->customer)
            <form method="POST" action="{{ route('admin.orders.coupon', $order) }}" class="panel flex flex-col gap-4 p-5 sm:flex-row sm:items-end sm:justify-between">
                @csrf
                <div class="min-w-0 flex-1">
                    <h2 class="text-lg font-semibold">Send coupon before payment</h2>
                    <p class="mt-1 text-sm text-navy/65">Show this code in a popup on {{ $order->customer->name }}'s checkout page. They apply it there, and it is counted only after payment succeeds.</p>
                    <label for="coupon_id" class="mt-4 block text-sm font-medium">Active coupon</label>
                    <select id="coupon_id" name="coupon_id" class="mt-2 w-full rounded-xl border border-navy/15 bg-white px-4 py-2.5 text-sm sm:max-w-sm" @disabled($coupons->isEmpty())>
                        @forelse ($coupons as $coupon)
                            <option value="{{ $coupon->id }}">{{ $coupon->code }} · {{ $coupon->discountSummary() }}</option>
                        @empty
                            <option value="">No active coupons</option>
                        @endforelse
                    </select>
                    @error('coupon_id') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="btn-primary" @disabled($coupons->isEmpty())>Send coupon</button>
            </form>
        @endif
        @if ($order->payment_status === 'paid' && $order->order_status === 'awaiting_approval')
            <form method="POST" action="{{ route('admin.orders.approve', $order) }}" class="panel flex flex-wrap items-center justify-between gap-4 p-5">
                @csrf
                <p class="text-sm">Payment confirmed. Approve this order to release it for content assignment.</p>
                <button type="submit" class="btn-primary">Approve order</button>
            </form>
        @elseif ($order->payment_status === 'paid' && in_array($order->order_status, ['processing', 'completed'], true))
            <section id="assign-staff" class="panel overflow-hidden">
                <div class="border-b border-navy/10 px-5 py-4 sm:px-6">
                    <h2 class="text-lg font-semibold">Assign to SEO staff</h2>
                    <p class="mt-1 text-sm text-navy/60">Choose who will complete each placement on this order.</p>
                </div>
                <div class="divide-y divide-navy/10">
                    @include('admin.orders.partials.assign-forms', ['order' => $order, 'staff' => $staff, 'inputPrefix' => 'show-staff'])
                </div>
            </section>
        @endif
        <section class="panel overflow-hidden">
            <div class="border-b border-navy/10 px-5 py-4 sm:px-6">
                <h2 class="text-lg font-semibold">Order details</h2>
                <p class="mt-1 text-sm text-navy/60">Every placement stored on this customer order, including the target page and anchor text.</p>
            </div>
            @include('admin.orders.partials.items', ['order' => $order, 'detailed' => true])
            <div class="border-t border-navy/10 bg-canvas/40 px-5 py-4 sm:px-6">
                <h3 class="text-sm font-semibold">Pricing</h3>
                <div class="mt-3 sm:ml-auto sm:max-w-sm">
                    @include('admin.orders.partials.pricing', ['order' => $order])
                </div>
            </div>
        </section>
        <section class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            <article class="panel overflow-hidden">
                <div class="border-b border-navy/10 px-5 py-4 sm:px-6">
                    <h2 class="text-lg font-semibold">Payments</h2>
                </div>
                <ul class="divide-y divide-navy/10">
                    @forelse ($order->payments as $payment)
                        <li class="flex items-center justify-between gap-4 px-5 py-3.5 text-sm sm:px-6">
                            <div>
                                <a href="{{ route('admin.payments.show', $payment) }}" class="font-medium hover:text-brand">{{ $payment->transaction_id }}</a>
                                <p class="text-xs text-navy/55">{{ $payment->payment_method }} · {{ ucfirst($payment->status) }}</p>
                            </div>
                            <span class="tabular-nums">${{ number_format((float) $payment->amount, 2) }}</span>
                        </li>
                    @empty
                        <li class="px-5 py-6 text-sm text-navy/60 sm:px-6">No payment has been recorded for this order.</li>
                    @endforelse
                </ul>
            </article>
            <article class="panel p-5 sm:p-6">
                <h2 class="text-lg font-semibold">Invoice</h2>
                @if ($order->invoice)
                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt class="text-navy/60">Number</dt>
                            <dd class="font-medium">{{ $order->invoice->invoice_number }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-navy/60">Issued</dt>
                            <dd class="font-medium">{{ $order->invoice->issued_at?->format('M j, Y') }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-navy/60">Amount</dt>
                            <dd class="font-medium tabular-nums">${{ number_format((float) $order->invoice->total_amount, 2) }}</dd>
                        </div>
                    </dl>
                @else
                    <p class="mt-4 text-sm text-navy/60">No invoice has been issued for this order.</p>
                @endif
            </article>
        </section>
    </div>
@endsection
