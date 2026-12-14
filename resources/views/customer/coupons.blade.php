@extends('layouts.customer')

@section('title', 'Coupons')

@section('content')
    @php
        $groups = [
            'available' => [
                'heading' => 'Available coupons',
                'coupons' => $available,
                'empty' => 'No coupons to use right now. Offers you earn will show up here.',
                'rail' => 'bg-[#fff5f1] text-[#D63A10]',
                'badge' => 'bg-[#FFF1EC] text-[#D63A10]',
                'label' => 'Available',
            ],
            'used' => [
                'heading' => 'Used coupons',
                'coupons' => $used,
                'empty' => 'Coupons you redeem will be listed here.',
                'rail' => 'bg-[#EEF1F4] text-[#152029]/70',
                'badge' => 'bg-[#EEF1F4] text-[#152029]/70',
                'label' => 'Used',
            ],
            'expired' => [
                'heading' => 'Expired coupons',
                'coupons' => $expired,
                'empty' => 'Expired offers will show up here.',
                'rail' => 'bg-[#EEF1F4] text-[#152029]/40',
                'badge' => 'bg-[#EEF1F4] text-[#152029]/45',
                'label' => 'Expired',
            ],
        ];
    @endphp

    <div class="mx-auto max-w-5xl space-y-6">
        <section class="relative isolate overflow-hidden rounded-[1.75rem] bg-[#152029] px-5 py-7 text-white shadow-lg sm:px-8 sm:py-8" aria-labelledby="coupons-title">
            <div class="pointer-events-none absolute -top-24 -right-16 -z-10 h-72 w-72 rounded-full border border-white/10" aria-hidden="true"></div>
            <div class="pointer-events-none absolute top-3 -right-7 -z-10 h-48 w-48 rounded-full border border-[#FF4917]/30" aria-hidden="true"></div>
            <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
                <div class="max-w-2xl">
                    <p class="text-xs font-semibold tracking-[0.16em] text-[#ff9d7f] uppercase">Offers</p>
                    <h1 id="coupons-title" class="mt-3 font-display text-3xl font-bold leading-tight sm:text-4xl">Coupons</h1>
                    <p class="mt-3 max-w-xl text-sm leading-6 text-white/65">Available, used, and expired offers for your next order.</p>
                </div>
                <div class="grid grid-cols-3 gap-2 sm:min-w-72 sm:gap-3">
                    @foreach ($groups as $status => $group)
                        <a href="#coupon-{{ $status }}" class="rounded-2xl border border-white/10 bg-white/5 px-3 py-3 text-center transition hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                            <span class="block font-display text-2xl font-bold tabular-nums">{{ $group['coupons']->count() }}</span>
                            <span class="mt-1 block text-[11px] text-white/55">{{ $group['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        @if (session('success'))
            <p class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800" role="status">{{ session('success') }}</p>
        @endif
        @if ($errors->any())
            <p class="rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800" role="alert">{{ $errors->first() }}</p>
        @endif

        @if ($firstOrder)
            <section class="overflow-hidden rounded-2xl border border-[#FF4917]/15 bg-[#fff5f1]" aria-labelledby="first-order-offer">
                <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:p-6">
                    @php
                        $offerFigure = $firstOrder->discount_type === 'fixed'
                            ? '$'.rtrim(rtrim(number_format((float) $firstOrder->discount_value, 2), '0'), '.')
                            : rtrim(rtrim(number_format((float) $firstOrder->discount_value, 2), '0'), '.').'%';
                    @endphp
                    <div class="grid h-16 w-16 shrink-0 place-items-center rounded-2xl bg-[#FF4917] px-1 text-center text-white">
                        <span class="font-display text-lg font-bold leading-none">{{ $offerFigure }}</span>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold tracking-[0.14em] text-[#D63A10] uppercase">First order</p>
                        <h2 id="first-order-offer" class="mt-1 font-display text-xl font-bold text-[#152029]">{{ $firstOrder->summary() }} on your first purchase</h2>
                        <p class="mt-2 text-sm leading-6 text-[#152029]/70">This 10% offer is the only discount on your first order. It is applied automatically at checkout. @if ((float) $firstOrder->minimum_order_amount > 0) Minimum purchase ${{ number_format((float) $firstOrder->minimum_order_amount, 2) }}. @endif Other offers are available after this order is paid.</p>
                    </div>
                </div>
            </section>
        @elseif ($redeemedFirstOrder)
            <section class="flex flex-wrap items-center gap-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4" aria-labelledby="first-order-used">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-emerald-600 text-white" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7" /></svg>
                </span>
                <div class="min-w-0">
                    <h2 id="first-order-used" class="font-semibold text-[#152029]">First-order discount used</h2>
                    <p class="mt-1 text-sm text-[#152029]/70">You saved ${{ number_format((float) $redeemedFirstOrder->discount_amount, 2) }} on your first paid order.</p>
                </div>
                <p class="font-display text-2xl font-bold text-emerald-700 sm:ml-auto">${{ number_format((float) $redeemedFirstOrder->discount_amount, 2) }}</p>
            </section>
        @endif

        @foreach ($groups as $status => $group)
            <section id="coupon-{{ $status }}" class="scroll-mt-6 space-y-3" aria-labelledby="coupon-{{ $status }}-title">
                <div class="flex items-baseline justify-between gap-3 px-1">
                    <h2 id="coupon-{{ $status }}-title" class="font-display text-lg font-bold text-[#152029]">{{ $group['heading'] }}</h2>
                    <p class="text-xs font-medium text-[#152029]/45">{{ $group['coupons']->count() }}</p>
                </div>

                @forelse ($group['coupons'] as $coupon)
                    @php
                        $figure = $coupon->discount_type === 'percentage'
                            ? rtrim(rtrim(number_format((float) $coupon->discount_value, 2), '0'), '.').'%'
                            : '$'.number_format((float) $coupon->discount_value, 0);
                    @endphp
                    <article @class([
                        'panel overflow-hidden',
                        'opacity-80' => $status === 'expired',
                    ])>
                        <div class="flex flex-col sm:flex-row sm:items-stretch">
                            <div @class(['flex items-baseline justify-start gap-2 px-5 py-4 sm:w-36 sm:flex-col sm:items-center sm:justify-center sm:gap-1 sm:border-r sm:border-dashed sm:border-[#152029]/15 sm:px-4', $group['rail']])>
                                <p class="font-display text-3xl font-bold leading-none tabular-nums">{{ $figure }}</p>
                                <p class="text-[11px] font-semibold tracking-[0.14em] uppercase">off</p>
                            </div>
                            <div class="flex flex-1 flex-wrap items-center justify-between gap-4 px-5 py-4">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="font-semibold tracking-wide text-[#152029]">{{ $coupon->code }}</p>
                                        <span @class(['badge', $group['badge']])>{{ $group['label'] }}</span>
                                    </div>
                                    <p class="mt-1.5 text-sm text-[#152029]/70">{{ $coupon->discountSummary() }} · {{ str($coupon->type ?: 'promotional')->headline() }}</p>
                                    <p class="mt-1 text-sm text-[#152029]/70">{{ $coupon->packageLabel() }} · Minimum ${{ number_format((float) $coupon->minimum_order_amount, 2) }}</p>
                                    <p class="mt-1 text-xs text-[#152029]/45">{{ $coupon->expires_at ? 'Expires '.$coupon->expires_at->format('M j, Y') : 'No expiry date' }}</p>
                                </div>
                                @if ($status === 'available')
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($coupon->type === 'order_reward')
                                            @include('customer.coupons.order-reward', ['coupon' => $coupon, 'applyUrl' => route('customer.coupons.apply', $coupon), 'usesCode' => false, 'compact' => true])
                                        @else
                                            @if ($coupon->customer_id)
                                                <form method="POST" action="{{ route('customer.coupons.apply', $coupon) }}">
                                                    @csrf
                                                    <button class="btn-primary" type="submit">Apply</button>
                                                </form>
                                            @endif
                                            <button class="btn-outline" type="button" data-copy-coupon="{{ $coupon->code }}">
                                                <span data-copy-label>Copy code</span>
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <p class="rounded-2xl border border-dashed border-[#152029]/15 bg-white/60 px-5 py-6 text-sm text-[#152029]/55">{{ $group['empty'] }}</p>
                @endforelse
            </section>
        @endforeach
    </div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-copy-coupon]').forEach(function (button) {
    button.addEventListener('click', function () {
        var code = button.getAttribute('data-copy-coupon');
        var label = button.querySelector('[data-copy-label]');
        if (navigator.clipboard && code) {
            navigator.clipboard.writeText(code);
        }
        if (label) {
            label.textContent = 'Copied';
        }
        window.setTimeout(function () {
            if (label) {
                label.textContent = 'Copy code';
            }
        }, 1600);
    });
});
</script>
@endpush
