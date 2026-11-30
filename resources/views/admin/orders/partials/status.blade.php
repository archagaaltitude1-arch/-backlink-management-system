@php
    $label = match (true) {
        $order->payment_status === 'failed' => 'Payment failed',
        $order->payment_status === 'refunded' => 'Refunded',
        $order->payment_status !== 'paid' => 'Unpaid',
        default => str($order->order_status)->headline(),
    };
    $tone = match ($label) {
        'Unpaid', 'Awaiting Approval', 'Payment failed' => 'bg-amber-50 text-amber-800',
        'Refunded' => 'bg-canvas text-navy/70',
        'Completed' => 'bg-emerald-50 text-emerald-700',
        'Processing' => 'bg-sky-50 text-sky-800',
        default => 'bg-canvas text-navy',
    };
@endphp
<span class="badge {{ $tone }}">{{ $label }}</span>
