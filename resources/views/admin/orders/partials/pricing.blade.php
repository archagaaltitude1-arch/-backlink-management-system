@php
    $itemTotal = $order->merchandiseTotal();
    $packageDiscount = $order->packageDiscountIsSeparate() ? (float) $order->package_discount_amount : 0.0;
    $offerDiscount = (float) $order->discount_amount;
    $amountDue = (float) $order->total_amount;
    $paid = $order->payment_status === 'paid';
@endphp

<dl class="{{ $class ?? 'space-y-2 text-sm' }}">
    <div class="flex items-baseline justify-between gap-4">
        <dt class="text-navy/60">Items</dt>
        <dd class="shrink-0 font-medium tabular-nums">${{ number_format($itemTotal, 2) }}</dd>
    </div>
    @if ($packageDiscount > 0)
        <div class="flex items-baseline justify-between gap-4 text-emerald-800">
            <dt class="min-w-0">Package discount</dt>
            <dd class="shrink-0 font-medium tabular-nums">−${{ number_format($packageDiscount, 2) }}</dd>
        </div>
    @endif
    @if ($offerDiscount > 0)
        <div class="flex items-baseline justify-between gap-4 text-emerald-800">
            <dt class="min-w-0 break-words">{{ $order->discountLabel() }}</dt>
            <dd class="shrink-0 font-medium tabular-nums">−${{ number_format($offerDiscount, 2) }}</dd>
        </div>
    @endif
    <div class="flex items-baseline justify-between gap-4 border-t border-navy/10 pt-2">
        <dt class="font-semibold">{{ $paid ? 'Amount paid' : 'Amount due' }}</dt>
        <dd class="shrink-0 font-display text-lg font-semibold tabular-nums">${{ number_format($amountDue, 2) }}</dd>
    </div>
</dl>
