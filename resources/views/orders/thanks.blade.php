@extends('layouts.customer')

@section('title', 'Thank you')

@section('content')
    <div class="mx-auto max-w-3xl space-y-5 py-2">
        @if ($order->payment_status !== 'paid')
            <section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-navy/10">
                <div class="flex gap-4 p-6 sm:p-8">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-amber-50 text-amber-700 ring-1 ring-amber-200" aria-hidden="true">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8" /><path d="M12 8v5l3 2" /></svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold tracking-[0.14em] text-brand uppercase">Payment</p>
                        <h1 class="mt-2 text-3xl font-semibold">Waiting for confirmation</h1>
                        <p class="mt-3 text-sm leading-6 text-navy/70" role="status">Waiting for Stripe to confirm payment for {{ $order->order_number }}. Refresh this page in a moment.</p>
                    </div>
                </div>
            </section>
        @else
            @php
                $awaitingApproval = $order->order_status === 'awaiting_approval';
                $inProgress = $order->order_status === 'processing';
                $finished = $order->order_status === 'completed';
                $saved = (float) $order->discount_amount;
                $steps = [
                    ['label' => 'Payment received', 'detail' => 'Your payment is confirmed.', 'state' => 'complete'],
                    ['label' => 'Approval', 'detail' => $awaitingApproval ? 'A teammate reviews the order before work starts.' : 'The order has been accepted.', 'state' => $awaitingApproval ? 'current' : 'complete'],
                    ['label' => 'Placement', 'detail' => $finished ? 'This order is complete.' : 'Backlinks are placed after approval.', 'state' => $finished ? 'complete' : ($inProgress ? 'current' : 'upcoming')],
                ];
            @endphp
            <section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-navy/10">
                <div class="flex gap-4 p-6 sm:p-8">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-brand text-white" aria-hidden="true">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5" /></svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold tracking-[0.14em] text-brand uppercase">Payment complete</p>
                        <h1 class="mt-2 text-3xl font-semibold">Thank you</h1>
                        <p class="mt-3 max-w-xl text-sm leading-6 text-navy/70">Your payment for {{ $order->order_number }} is confirmed. The order total is ${{ number_format((float) $order->total_amount, 2) }}@if ($awaitingApproval) and it is awaiting approval. The order confirmation email is sent after that approval.@else.@endif</p>
                    </div>
                </div>

                <dl class="grid border-t border-navy/10 sm:grid-cols-3">
                    <div class="px-6 py-4 sm:px-8">
                        <dt class="text-xs font-medium text-navy/50">Order number</dt>
                        <dd class="mt-1 break-all text-sm font-semibold">{{ $order->order_number }}</dd>
                        <dd class="mt-1 text-xs text-navy/50">Placed {{ $order->created_at->timezone(config('app.timezone'))->format('M j, Y') }}</dd>
                    </div>
                    <div class="border-t border-navy/10 px-6 py-4 sm:border-t-0 sm:border-l sm:px-8">
                        <dt class="text-xs font-medium text-navy/50">Amount paid</dt>
                        <dd class="mt-1 text-sm font-semibold tabular-nums">${{ number_format((float) $order->total_amount, 2) }}</dd>
                        @if ($saved > 0)
                            <dd class="mt-1 text-xs text-emerald-700">Saved ${{ number_format($saved, 2) }}</dd>
                        @endif
                    </div>
                    <div class="border-t border-navy/10 px-6 py-4 sm:border-t-0 sm:border-l sm:px-8">
                        <dt class="text-xs font-medium text-navy/50">Status</dt>
                        <dd class="mt-1 inline-flex items-center gap-2 text-sm font-semibold">
                            <span class="h-2 w-2 rounded-full {{ $finished ? 'bg-emerald-500' : 'bg-brand' }}" aria-hidden="true"></span>
                            {{ str($order->order_status)->headline() }}
                        </dd>
                    </div>
                </dl>

                <div class="flex flex-wrap items-center gap-3 border-t border-navy/10 px-6 py-5 sm:px-8">
                    @if ($order->invoice)
                        <a class="btn-primary" href="{{ route('customer.invoices.download', $order->invoice) }}">Download invoice</a>
                    @endif
                    <a class="btn-navy" href="{{ route('packages.index') }}">Shop more</a>
                    <a class="inline-flex min-h-11 items-center text-sm font-semibold text-navy underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand sm:ml-auto" href="{{ route('orders.show', $order) }}">View order</a>
                </div>
            </section>

            @if (session('success'))
                <p class="rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{{ session('success') }}</p>
            @endif

            @if ($order->items->isNotEmpty())
                <section class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-navy/10" aria-labelledby="thanks-items-heading">
                    <h2 id="thanks-items-heading" class="text-base font-semibold">In this order</h2>
                    <ul class="mt-4 flex flex-col gap-3">
                        @foreach ($order->items as $item)
                            <li class="flex items-baseline justify-between gap-4 border-b border-navy/10 pb-3 last:border-b-0 last:pb-0">
                                <span class="min-w-0 text-sm">
                                    <span class="font-medium">{{ $item->item_name }}</span>
                                    @if ((int) $item->quantity > 1)
                                        <span class="text-navy/50"> × {{ $item->quantity }}</span>
                                    @endif
                                </span>
                                <span class="shrink-0 text-sm font-semibold tabular-nums">${{ number_format((float) $item->unit_price * max(1, (int) $item->quantity), 2) }}</span>
                            </li>
                        @endforeach
                        @if ($saved > 0)
                            <li class="flex items-baseline justify-between gap-4 border-b border-navy/10 pb-3 last:border-b-0 last:pb-0">
                                <span class="text-sm text-navy/70">Discount</span>
                                <span class="shrink-0 text-sm font-semibold text-emerald-700 tabular-nums">-${{ number_format($saved, 2) }}</span>
                            </li>
                        @endif
                    </ul>
                </section>
            @endif

            <section class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-navy/10" aria-labelledby="thanks-next-heading">
                <h2 id="thanks-next-heading" class="text-base font-semibold">What happens next</h2>
                <ol class="mt-5 flex flex-col gap-5">
                    @foreach ($steps as $index => $step)
                        <li class="flex gap-3">
                            <span @class([
                                'grid h-7 w-7 shrink-0 place-items-center rounded-full border text-xs font-bold',
                                'border-brand bg-brand text-white' => $step['state'] === 'complete',
                                'border-brand bg-white text-brand ring-4 ring-brand/10' => $step['state'] === 'current',
                                'border-navy/15 bg-white text-navy/40' => $step['state'] === 'upcoming',
                            ])>
                                @if ($step['state'] === 'complete')
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="m3.5 8.5 3 3 6-7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                @else
                                    {{ $index + 1 }}
                                @endif
                            </span>
                            <span class="min-w-0 pt-0.5">
                                <span class="block text-sm font-semibold">{{ $step['label'] }}</span>
                                <span class="mt-0.5 block text-sm leading-5 text-navy/60">{{ $step['detail'] }}</span>
                                <span class="sr-only">{{ ucfirst($step['state']) }}</span>
                            </span>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-navy/10">
                <div class="flex gap-4">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-brand/10 text-brand" aria-hidden="true">
                        <x-ui.icon name="spark" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <h2 class="font-semibold">Shop more to gain more discounts</h2>
                        <p class="mt-2 text-sm leading-6 text-navy/70">{{ $shopMore }}</p>
                        <a class="mt-4 inline-flex font-semibold text-brand hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand" href="{{ route('customer.coupons') }}">View coupons</a>
                    </div>
                </div>
            </section>

        @endif
    </div>
@endsection
