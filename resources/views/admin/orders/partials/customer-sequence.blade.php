@php
    $showContact = $showContact ?? true;
@endphp
<p class="{{ $showContact ? 'mt-2' : 'mt-1' }} flex flex-wrap items-center gap-2">
    <span class="rounded-full bg-navy/5 px-2.5 py-1 text-[11px] font-semibold text-navy">{{ $order->customerOrderLabel() }}</span>
    <span class="text-sm font-medium">{{ $order->customer?->name ?? 'Guest checkout' }}</span>
</p>
@if ($showContact)
    <p class="text-xs text-navy/50">{{ $order->customer?->email ?? 'No account email' }} · {{ $order->created_at?->format('M j, Y g:i A') }}</p>
@endif
<p class="mt-1 text-xs text-navy/55">{{ $order->customerOrderCountSummary() }} · {{ $order->couponDiscountHint($loyalty ?? null) }}</p>
