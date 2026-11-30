@extends('layouts.customer')

@section('title', 'Customer Dashboard')

@section('content')
    <div class="mx-auto max-w-[1320px] space-y-6 sm:space-y-8">
        <section class="relative isolate overflow-hidden rounded-[1.75rem] bg-[#152029] px-5 py-7 text-white shadow-lg sm:px-8 sm:py-9 lg:px-10" aria-labelledby="dashboard-title">
            <div class="pointer-events-none absolute -top-24 -right-16 -z-10 h-72 w-72 rounded-full border border-white/10"></div>
            <div class="pointer-events-none absolute top-3 -right-7 -z-10 h-48 w-48 rounded-full border border-[#FF4917]/30"></div>
            <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
                <div class="max-w-3xl">
                    <p class="text-xs font-semibold tracking-[0.16em] text-[#ff9d7f] uppercase">Customer workspace</p>
                    <h1 id="dashboard-title" class="mt-3 font-display text-3xl font-bold leading-tight sm:text-4xl">Your placements, in motion.</h1>
                    <p class="mt-3 max-w-2xl text-sm leading-6 text-white/65 sm:text-base">Welcome back, {{ $customer->name }}. Follow every order from approval through publication and delivery.</p>
                    <div class="mt-6 flex flex-wrap gap-3">
                        <a href="{{ route('customer.services') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-[#FF4917] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#e33f13] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">Explore services</a>
                        <a href="{{ route('orders.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-white/10 px-4 py-2.5 text-sm font-semibold text-white ring-1 ring-white/15 transition hover:bg-white/15 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">View all orders</a>
                    </div>
                </div>
                <div class="flex items-center gap-4 rounded-2xl border border-white/10 bg-white/5 p-4 lg:min-w-52">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-[#FF4917] text-xl font-bold" aria-hidden="true">{{ $activeOrderCount }}</span>
                    <span>
                        <span class="block text-xs text-white/55">Orders moving</span>
                        <span class="mt-1 block font-display text-lg font-bold">{{ $activeOrderCount === 1 ? 'One active order' : $activeOrderCount.' active orders' }}</span>
                    </span>
                </div>
            </div>
        </section>

        @if ($actionRequiredCount > 0)
            <section class="rounded-2xl border border-[#FF4917]/20 bg-[#fff5f1] p-4 sm:p-5" aria-labelledby="attention-title">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold tracking-[0.14em] text-[#D63A10] uppercase">Your next steps</p>
                        <h2 id="attention-title" class="mt-1 font-display text-lg font-bold text-[#152029]">{{ $actionRequiredCount }} {{ $actionRequiredCount === 1 ? 'thing needs' : 'things need' }} your attention</h2>
                    </div>
                    <span class="grid h-9 w-9 place-items-center rounded-full bg-[#FF4917] text-sm font-bold text-white" aria-hidden="true">{{ $actionRequiredCount }}</span>
                </div>
                <div class="mt-4 flex flex-wrap gap-3">
                    @if ($paymentActionCount > 0)
                        <a href="{{ route('orders.index') }}" class="inline-flex min-h-10 items-center gap-2 rounded-xl bg-white px-3.5 py-2 text-sm font-semibold text-[#152029] ring-1 ring-[#152029]/10 transition hover:ring-[#FF4917]/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917]">
                            <span class="h-2 w-2 rounded-full bg-[#FF4917]" aria-hidden="true"></span>
                            {{ $paymentActionCount }} {{ $paymentActionCount === 1 ? 'payment' : 'payments' }} to complete
                        </a>
                    @endif
                    @if ($reviewActionCount > 0)
                        <a href="{{ route('customer.backlinks') }}" class="inline-flex min-h-10 items-center gap-2 rounded-xl bg-white px-3.5 py-2 text-sm font-semibold text-[#152029] ring-1 ring-[#152029]/10 transition hover:ring-[#FF4917]/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917]">
                            <span class="h-2 w-2 rounded-full bg-[#FF4917]" aria-hidden="true"></span>
                            {{ $reviewActionCount }} {{ $reviewActionCount === 1 ? 'placement' : 'placements' }} to review
                        </a>
                    @endif
                </div>
            </section>
        @endif

        <section class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4" aria-label="Account summary">
            <a href="{{ route('customer.wallet') }}" class="group rounded-2xl bg-white p-4 shadow-sm ring-1 ring-[#152029]/10 transition hover:-translate-y-0.5 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917] sm:p-5">
                <span class="flex items-center justify-between gap-2 text-xs font-medium text-slate-500"><span>Wallet balance</span><span class="grid h-8 w-8 place-items-center rounded-lg bg-[#152029] text-white" aria-hidden="true">$</span></span>
                <span class="mt-3 block break-words font-display text-2xl font-bold tabular-nums text-[#152029] sm:text-3xl">{{ number_format($wallet->available_balance) }}</span>
                <span class="mt-1 block text-xs text-slate-500">{{ number_format($wallet->reserved_balance) }} reserved</span>
            </a>
            <a href="{{ route('orders.index') }}" class="group rounded-2xl bg-white p-4 shadow-sm ring-1 ring-[#152029]/10 transition hover:-translate-y-0.5 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917] sm:p-5">
                <span class="flex items-center justify-between gap-2 text-xs font-medium text-slate-500"><span>Active orders</span><span class="grid h-8 w-8 place-items-center rounded-lg bg-[#fff0eb] text-[#D63A10]" aria-hidden="true">↗</span></span>
                <span class="mt-3 block break-words font-display text-2xl font-bold tabular-nums text-[#152029] sm:text-3xl">{{ $activeOrderCount }}</span>
                <span class="mt-1 block text-xs text-slate-500">{{ $orderCount }} total orders</span>
            </a>
            <a href="{{ $paymentActionCount > 0 ? route('orders.index') : route('customer.backlinks') }}" class="group rounded-2xl bg-white p-4 shadow-sm ring-1 ring-[#152029]/10 transition hover:-translate-y-0.5 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917] sm:p-5">
                <span class="flex items-center justify-between gap-2 text-xs font-medium text-slate-500"><span>Needs your attention</span><span class="grid h-8 w-8 place-items-center rounded-lg {{ $actionRequiredCount > 0 ? 'bg-[#FF4917] text-white' : 'bg-emerald-50 text-emerald-700' }}" aria-hidden="true">{{ $actionRequiredCount > 0 ? '!' : '✓' }}</span></span>
                <span class="mt-3 block break-words font-display text-2xl font-bold tabular-nums text-[#152029] sm:text-3xl">{{ $actionRequiredCount }}</span>
                <span class="mt-1 block text-xs text-slate-500">{{ $actionRequiredCount > 0 ? 'Review the items above' : 'You are all caught up' }}</span>
            </a>
            <a href="{{ route('customer.saved-websites') }}" class="group rounded-2xl bg-white p-4 shadow-sm ring-1 ring-[#152029]/10 transition hover:-translate-y-0.5 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917] sm:p-5">
                <span class="flex items-center justify-between gap-2 text-xs font-medium text-slate-500"><span>Saved websites</span><span class="grid h-8 w-8 place-items-center rounded-lg bg-[#fff0eb] text-[#D63A10]" aria-hidden="true">◎</span></span>
                <span class="mt-3 block break-words font-display text-2xl font-bold tabular-nums text-[#152029] sm:text-3xl">{{ $savedWebsiteCount }}</span>
                <span class="mt-1 block text-xs text-slate-500">Your publisher shortlist</span>
            </a>
        </section>

        <section class="space-y-4" aria-labelledby="tracking-title">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold tracking-[0.14em] text-[#D63A10] uppercase">Live tracking</p>
                    <h2 id="tracking-title" class="mt-1 font-display text-2xl font-bold text-[#152029] sm:text-3xl">Every placement, accounted for.</h2>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Order progress rolls up from its placements. A live link or completed placement never marks the whole order delivered on its own.</p>
                </div>
                <a href="{{ route('orders.index') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg px-3 text-sm font-semibold text-[#D63A10] transition hover:bg-[#fff0eb] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917]">All orders <span aria-hidden="true">→</span></a>
            </div>

            @forelse ($trackingOrders as $tracking)
                @include('orders.partials.tracking', ['tracking' => $tracking])
            @empty
                <div class="rounded-[1.5rem] border border-dashed border-[#152029]/20 bg-white px-5 py-10 text-center sm:px-8">
                    <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-[#fff0eb] text-xl text-[#D63A10]" aria-hidden="true">↗</span>
                    <h3 class="mt-4 font-display text-lg font-bold text-[#152029]">No active placements right now</h3>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">New orders will appear here as soon as they are placed. Your completed orders are still available in order history.</p>
                    <a href="{{ route('customer.services') }}" class="mt-5 inline-flex min-h-11 items-center justify-center rounded-xl bg-[#FF4917] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#e33f13] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#152029]">Explore services</a>
                </div>
            @endforelse
        </section>

        <div class="grid gap-5 xl:grid-cols-[minmax(0,1.35fr)_minmax(300px,0.65fr)]">
            <section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-[#152029]/10" aria-labelledby="recent-orders-title">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#152029]/10 px-5 py-4 sm:px-6">
                    <div>
                        <p class="text-[11px] font-semibold tracking-[0.14em] text-slate-500 uppercase">History</p>
                        <h2 id="recent-orders-title" class="mt-1 font-display text-lg font-bold text-[#152029]">Recent orders</h2>
                    </div>
                    <a href="{{ route('orders.index') }}" class="text-sm font-semibold text-[#D63A10] hover:underline">All orders</a>
                </div>
                <div class="divide-y divide-[#152029]/10">
                    @forelse ($recentOrders as $order)
                        <a href="{{ route('orders.show', $order) }}" class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-inset focus-visible:outline-[#FF4917] sm:px-6">
                            <div class="min-w-0">
                                <p class="break-all text-sm font-semibold text-[#152029]">{{ $order->order_number }}</p>
                                <p class="mt-1 break-words text-xs text-slate-500">{{ $order->items->pluck('item_name')->implode(', ') }}</p>
                                <p class="mt-1 text-xs text-slate-400">{{ $order->created_at->format('M j, Y') }} · {{ $order->items->sum('quantity') }} items</p>
                            </div>
                            <div class="text-right">
                                <p class="font-semibold text-[#152029]">${{ number_format((float) $order->total_amount, 2) }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $order->payment_status === 'paid' ? str($order->order_status)->headline() : ucfirst($order->payment_status) }}</p>
                            </div>
                        </a>
                    @empty
                        <p class="px-5 py-8 text-center text-sm text-slate-500">Your orders will appear here after checkout.</p>
                    @endforelse
                </div>
            </section>

            <aside class="space-y-5">
                <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-[#152029]/10 sm:p-6" aria-labelledby="account-tools-title">
                    <p class="text-[11px] font-semibold tracking-[0.14em] text-slate-500 uppercase">Quick access</p>
                    <h2 id="account-tools-title" class="mt-1 font-display text-lg font-bold text-[#152029]">Your account tools</h2>
                    <div class="mt-4 divide-y divide-[#152029]/10">
                        <a href="{{ route('customer.payment-methods') }}" class="flex items-center justify-between gap-3 py-3 text-sm transition hover:text-[#D63A10]">
                            <span><span class="block font-semibold text-[#152029]">Payment methods</span><span class="mt-1 block text-xs text-slate-500">{{ $savedCard ? $savedCard->brand.' ending in '.$savedCard->last_four : 'No saved card yet' }}</span></span><span class="text-[#D63A10]" aria-hidden="true">→</span>
                        </a>
                        <a href="{{ route('customer.invoices') }}" class="flex items-center justify-between gap-3 py-3 text-sm transition hover:text-[#D63A10]"><span class="font-semibold text-[#152029]">Invoices</span><span class="text-[#D63A10]" aria-hidden="true">→</span></a>
                        <a href="{{ route('customer.coupons') }}" class="flex items-center justify-between gap-3 py-3 text-sm transition hover:text-[#D63A10]"><span class="font-semibold text-[#152029]">Coupons and offers</span><span class="text-[#D63A10]" aria-hidden="true">→</span></a>
                    </div>
                </section>

                @if (! empty($firstOrder))
                    <section class="rounded-2xl border border-[#FF4917]/15 bg-[#fff5f1] p-5 sm:p-6" aria-labelledby="offer-title">
                        <p class="text-[11px] font-semibold tracking-[0.14em] text-[#D63A10] uppercase">New customer offer</p>
                        <h2 id="offer-title" class="mt-2 font-display text-lg font-bold text-[#152029]">{{ $firstOrder->summary() }} on your first order</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-600">This 10% offer is applied automatically at checkout and cannot be replaced.</p>
                        <a class="mt-4 inline-flex min-h-10 items-center text-sm font-semibold text-[#D63A10] hover:underline" href="{{ route('customer.coupons') }}">View offer details <span class="ml-1" aria-hidden="true">→</span></a>
                    </section>
                @endif
            </aside>
        </div>

        @if ($availableCoupons->isNotEmpty())
            <section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-[#152029]/10" aria-labelledby="available-coupons-title">
                <div class="border-b border-[#152029]/10 px-5 py-4 sm:px-6">
                    <p class="text-[11px] font-semibold tracking-[0.14em] text-slate-500 uppercase">Offers</p>
                    <h2 id="available-coupons-title" class="mt-1 font-display text-lg font-bold text-[#152029]">Available coupons</h2>
                </div>
                <div class="divide-y divide-[#152029]/10">
                    @foreach ($availableCoupons as $coupon)
                        <article class="flex flex-wrap items-center justify-between gap-4 px-5 py-4 sm:px-6">
                            <div class="min-w-0">@include('customer.coupons.order-reward', ['coupon' => $coupon, 'showActions' => false])</div>
                            <form method="POST" action="{{ route('customer.coupons.apply', $coupon) }}">
                                @csrf
                                <button class="inline-flex min-h-10 items-center justify-center rounded-xl bg-[#152029] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#263846] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917]" type="submit">Use on next purchase</button>
                            </form>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
