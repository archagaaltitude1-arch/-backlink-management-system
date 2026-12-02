@extends('layouts.customer')

@section('title', 'Order '.$order->order_number)

@section('content')
    <div class="mx-auto max-w-6xl space-y-6 sm:space-y-8">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div class="min-w-0">
                <a href="{{ route('orders.index') }}" class="inline-flex min-h-9 items-center gap-2 rounded-lg text-sm font-semibold text-[#D63A10] hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917]"><span aria-hidden="true">←</span> All orders</a>
                <p class="mt-3 text-[11px] font-semibold tracking-[0.15em] text-slate-500 uppercase">Order details</p>
                <h1 class="mt-1 break-all font-display text-2xl font-bold text-[#152029] sm:text-3xl">{{ $order->order_number }}</h1>
                <p class="mt-2 text-sm text-slate-500">Placed {{ $order->created_at->format('M j, Y g:i A') }}</p>
            </div>
            @if ($order->invoice)
                <a class="inline-flex min-h-11 items-center justify-center rounded-xl border border-[#152029]/15 bg-white px-4 py-2.5 text-sm font-semibold text-[#152029] transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917]" href="{{ route('customer.invoices.download', $order->invoice) }}">Download invoice</a>
            @endif
        </header>

        @if (request()->query('stripe') === 'returned' && $order->payment_status !== 'paid')
            <p class="rounded-xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-900" role="status">Waiting for Stripe to confirm payment. Refresh this page in a moment.</p>
        @endif
        @if ($order->order_status === 'awaiting_approval')
            <p class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">Payment confirmed. Your order is awaiting admin approval. The order confirmation email is sent after that approval.</p>
        @endif
        @if (session('success'))
            <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">{{ session('error') }}</div>
        @endif

        <section class="grid gap-3 sm:grid-cols-3" aria-label="Order summary">
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-[#152029]/10">
                <p class="text-xs font-medium text-slate-500">Order status</p>
                <p class="mt-2 font-semibold text-[#152029]">{{ str($order->order_status)->headline() }}</p>
            </div>
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-[#152029]/10">
                <p class="text-xs font-medium text-slate-500">Payment status</p>
                <p class="mt-2 font-semibold text-[#152029]">{{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}</p>
            </div>
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-[#152029]/10">
                <p class="text-xs font-medium text-slate-500">Order total</p>
                <p class="mt-2 font-display text-xl font-bold text-[#152029]">${{ number_format((float) $order->total_amount, 2) }}</p>
                @if ((float) $order->discount_amount > 0)
                    <p class="mt-1 text-xs text-slate-500">${{ number_format((float) $order->discount_amount, 2) }} off{{ $order->coupon_code ? ' · '.$order->coupon_code : '' }}</p>
                @endif
            </div>
        </section>

        @include('orders.partials.tracking', ['tracking' => $tracking])
    </div>
@endsection
