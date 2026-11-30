@extends('layouts.admin')

@section('title', 'Order Management')

@section('content')
    <div class="space-y-6">
        @include('admin.niches.partials.alerts')
        <section>
            <p class="text-xs font-semibold tracking-wider text-brand uppercase">Admin</p>
            <h1 class="mt-2 text-2xl font-semibold">Order Management</h1>
            <p class="mt-2 max-w-3xl text-sm leading-6 text-navy/70">Each customer order is stored with the placements they bought, which purchase this is for that customer, any discount that applied, and the amount paid. Use the order count to decide first-order and loyalty coupons. Unpaid orders stay with the customer. After payment, approve the order, then assign each placement to SEO staff.</p>
        </section>
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article class="panel p-5">
                <p class="text-sm text-navy/60">Customer orders</p>
                <p class="mt-3 font-display text-3xl font-semibold tabular-nums">{{ $orderCount }}</p>
            </article>
            <article class="panel p-5">
                <p class="text-sm text-navy/60">Needs SEO staff</p>
                <p class="mt-3 font-display text-3xl font-semibold tabular-nums">{{ $needsStaffCount }}</p>
            </article>
            <article class="panel p-5">
                <p class="text-sm text-navy/60">With SEO staff</p>
                <p class="mt-3 font-display text-3xl font-semibold tabular-nums">{{ $withStaffCount }}</p>
            </article>
            <article class="panel p-5">
                <p class="text-sm text-navy/60">Waiting for approval</p>
                <p class="mt-3 font-display text-3xl font-semibold tabular-nums">{{ $awaitingApprovalCount }}</p>
            </article>
        </section>
        <section class="panel overflow-hidden">
            <form method="GET" action="{{ route('admin.orders') }}" class="grid gap-3 border-b border-navy/10 px-5 py-4 sm:px-6 lg:grid-cols-[minmax(0,1fr)_11rem_13rem_auto] lg:items-end">
                <div class="min-w-0">
                    <label for="q" class="text-sm font-medium">Search customer orders</label>
                    <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Order number, customer, or anchor text" class="mt-2 w-full rounded-xl border border-navy/15 bg-white px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-brand/30">
                </div>
                <div>
                    <label for="order_status" class="text-sm font-medium">Order status</label>
                    <select id="order_status" name="order_status" class="mt-2 w-full rounded-xl border border-navy/15 bg-white px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-brand/30">
                        <option value="">All</option>
                        @foreach ($orderStatuses as $status)
                            <option value="{{ $status }}" @selected($orderStatus === $status)>{{ str($status)->headline() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="assignment" class="text-sm font-medium">SEO assignment</label>
                    <select id="assignment" name="assignment" class="mt-2 w-full rounded-xl border border-navy/15 bg-white px-4 py-2.5 text-sm outline-none focus:border-brand focus:ring-2 focus:ring-brand/30">
                        <option value="">All</option>
                        @foreach ($assignmentFilters as $value => $label)
                            <option value="{{ $value }}" @selected($assignment === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn-navy">Apply</button>
            </form>
            <div class="divide-y divide-navy/10">
                @forelse ($orders as $order)
                    <article class="px-5 py-5 sm:px-6">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold hover:text-brand">{{ $order->order_number }}</a>
                                    @include('admin.orders.partials.status', ['order' => $order])
                                </div>
                                @include('admin.orders.partials.customer-sequence', ['order' => $order, 'loyalty' => $loyalty])
                            </div>
                            <a href="{{ route('admin.orders.show', $order) }}" class="text-sm font-semibold text-brand">View order details</a>
                        </div>
                        <div class="mt-4 overflow-hidden rounded-xl border border-navy/10">
                            @include('admin.orders.partials.items', ['order' => $order, 'detailed' => false])
                            <div class="border-t border-navy/10 bg-canvas/40 px-5 py-4 sm:ml-auto sm:max-w-sm sm:px-6">
                                @include('admin.orders.partials.pricing', ['order' => $order])
                            </div>
                        </div>
                        @if ($order->payment_status !== 'paid')
                            <p class="mt-4 text-sm text-navy/60">Waiting for customer payment. Approval and SEO assignment start after payment is completed.</p>
                        @elseif ($order->order_status === 'awaiting_approval')
                            <form method="POST" action="{{ route('admin.orders.approve', $order) }}" class="mt-4 flex flex-col gap-3 rounded-xl border border-navy/10 bg-canvas/40 p-4 sm:flex-row sm:items-center sm:justify-between">
                                @csrf
                                <p class="text-sm">Payment is complete. Approve this order, then assign the work to SEO staff.</p>
                                <button type="submit" class="btn-primary">Approve order</button>
                            </form>
                        @endif
                        @if ($order->payment_status === 'paid' && in_array($order->order_status, ['processing', 'completed'], true))
                            @include('admin.orders.partials.assign-forms', [
                                'order' => $order,
                                'staff' => $staff,
                                'inputPrefix' => 'list-staff',
                                'formClass' => 'mt-4 grid gap-3 rounded-xl border border-navy/10 bg-canvas/40 p-4 lg:grid-cols-[minmax(0,1fr)_16rem_auto] lg:items-end',
                            ])
                        @endif
                    </article>
                @empty
                    <p class="px-5 py-8 text-sm text-navy/60 sm:px-6">
                        {{ $search !== '' || $orderStatus !== '' || $assignment !== '' ? 'No orders match this search.' : 'No orders have been placed yet.' }}
                    </p>
                @endforelse
            </div>
            @include('admin.partials.pagination', ['records' => $orders])
        </section>
    </div>
@endsection
