@extends('layouts.customer')

@section('title', 'Order History')

@section('content')
    @php
        $orderCount = method_exists($orders, 'total') ? $orders->total() : $orders->count();
    @endphp
    <div class="mx-auto max-w-6xl space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-[11px] font-semibold tracking-[0.14em] text-[#D63A10] uppercase">Service orders</p>
                <h1 class="mt-1 font-display text-3xl font-bold text-[#152029]">Order history</h1>
                <p class="mt-2 text-sm text-slate-500">Every order, from payment through delivery.</p>
            </div>
            <p class="text-sm font-semibold text-[#152029]">{{ $orderCount === 1 ? '1 order' : $orderCount.' orders' }}</p>
        </div>
        @if (session('success'))
            <div class="rounded-xl bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
        @endif
        <section class="panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead class="bg-[#F6F7F9] text-[11px] font-semibold tracking-[0.12em] text-slate-500 uppercase">
                        <tr>
                            <th class="px-5 py-3.5 font-semibold">Order</th>
                            <th class="px-5 py-3.5 font-semibold">Items</th>
                            <th class="px-5 py-3.5 font-semibold">Total</th>
                            <th class="px-5 py-3.5 font-semibold">Status</th>
                            <th class="px-5 py-3.5"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $order)
                            @php
                                $quantity = $order->items->sum('quantity');
                                $statusLabel = $order->payment_status === 'failed' || $order->order_status === 'cancelled'
                                    ? ($order->payment_status === 'failed' ? 'Payment failed' : 'Cancelled')
                                    : ($order->payment_status !== 'paid' || $order->order_status === 'pending'
                                        ? ($order->payment_status !== 'paid' ? 'Awaiting payment' : 'Pending')
                                        : ($order->order_status === 'awaiting_approval' ? 'Awaiting approval' : str($order->order_status)->headline()));
                                $statusClass = match (true) {
                                    $order->payment_status === 'failed', $order->order_status === 'cancelled' => 'bg-[#FDECEC] text-[#B42318]',
                                    $order->payment_status !== 'paid', $order->order_status === 'pending' => 'bg-[#FFF4EC] text-[#C45C12]',
                                    $order->order_status === 'awaiting_approval' => 'bg-[#FFF1EC] text-[#D63A10]',
                                    $order->order_status === 'processing' => 'bg-[#E8F1FB] text-[#1D4E89]',
                                    $order->order_status === 'completed' => 'bg-[#E7F6EE] text-[#157347]',
                                    default => 'bg-[#F2F4F7] text-[#344054]',
                                };
                            @endphp
                            <tr class="border-t border-[#152029]/8 transition hover:bg-[#FAFBFC]">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-[#152029]">{{ $order->order_number }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $order->created_at->format('M j, Y') }}</p>
                                </td>
                                <td class="px-5 py-4 text-[#152029]">{{ $quantity }} {{ $quantity === 1 ? 'item' : 'items' }}</td>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-[#152029]">${{ number_format((float) $order->total_amount, 2) }}</p>
                                    @if ((float) $order->discount_amount > 0)
                                        <p class="mt-1 text-xs text-emerald-700">Saved ${{ number_format((float) $order->discount_amount, 2) }}{{ $order->offer_type === 'first_order' ? ' · 10% new-customer offer' : '' }}{{ $order->coupon_code ? ' · '.$order->coupon_code : '' }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4"><span class="inline-flex min-h-7 items-center rounded-full px-2.5 text-xs font-semibold {{ $statusClass }}">{{ $statusLabel }}</span></td>
                                <td class="px-5 py-4 text-right"><a class="inline-flex min-h-9 items-center rounded-full border border-[#E3E5E8] px-3.5 text-sm font-semibold text-[#152029] transition hover:border-[#152029] hover:bg-[#152029] hover:text-white" href="{{ route('orders.show', $order) }}">View</a></td>
                            </tr>
                        @empty
                            <tr><td class="px-5 py-12 text-center text-slate-500" colspan="5">No orders yet. Browse services to place the first one.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
