@extends('layouts.seo')

@section('title', 'Assigned Orders')

@section('content')
<div class="space-y-6">
    <!-- Header banner -->
    <div class="panel p-6 sm:p-8 border-l-4 border-l-brand">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <p class="text-xs font-semibold tracking-wider text-brand uppercase">Order Fulfillment & Verification</p>
                <h1 class="mt-1 text-2xl font-bold text-navy">Assigned Orders</h1>
                <p class="mt-1.5 text-sm text-navy/70">
                    Review target URLs, anchor texts, and customer requirements, and update your assigned order status.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <span class="badge bg-navy text-white px-3 py-1.5 text-xs font-medium">
                    Total: {{ count($orders) }} Orders
                </span>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-xl bg-emerald-50 p-4 text-sm font-medium text-emerald-800 ring-1 ring-emerald-200 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="h-5 w-5 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl bg-rose-50 p-4 text-sm font-medium text-rose-800 ring-1 ring-rose-200">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Controls: Status Filter Tabs & Search -->
    <div class="panel p-4 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <!-- Status Tabs -->
        <div class="flex flex-wrap items-center gap-1.5">
            @php
                $tabs = [
                    'all' => 'All Orders',
                    'assigned' => 'Assigned',
                    'in_progress' => 'In Progress',
                    'published' => 'Published / Ready',
                    'completed' => 'Completed',
                ];
            @endphp
            @foreach ($tabs as $key => $label)
                <a
                    href="{{ route('seo.assigned-orders', ['status' => $key, 'search' => $searchTerm]) }}"
                    @class([
                        'rounded-xl px-3.5 py-1.5 text-xs font-medium transition',
                        'bg-brand text-white shadow-sm' => $currentFilter === $key,
                        'text-navy/70 hover:bg-canvas hover:text-navy' => $currentFilter !== $key,
                    ])
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <!-- Search Form -->
        <form method="GET" action="{{ route('seo.assigned-orders') }}" class="flex items-center gap-2">
            <input type="hidden" name="status" value="{{ $currentFilter }}">
            <div class="relative w-full sm:w-64">
                <input
                    type="text"
                    name="search"
                    value="{{ $searchTerm }}"
                    placeholder="Search by order, domain, anchor..."
                    class="block w-full rounded-xl border border-navy/20 bg-white py-2 pl-9 pr-3 text-xs text-navy placeholder:text-navy/40 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20 transition"
                >
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                    <svg class="h-3.5 w-3.5 text-navy/40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>
            <button type="submit" class="btn-navy text-xs px-3.5 py-2">
                Search
            </button>
            @if ($searchTerm)
                <a href="{{ route('seo.assigned-orders', ['status' => $currentFilter]) }}" class="text-xs text-navy/50 hover:text-navy">
                    Clear
                </a>
            @endif
        </form>
    </div>

    <!-- Orders Detailed Cards Grid / List -->
    <div class="space-y-4">
        @forelse ($orders as $order)
            <div class="panel p-5 sm:p-6 transition hover:shadow-md border border-navy/10">
                <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-6">
                    <!-- Left: Main Order Metadata -->
                    <div class="flex-1 space-y-4">
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="font-display text-base font-bold text-navy">{{ $order['id'] }}</span>
                            <span class="badge bg-navy/5 text-navy font-semibold text-xs">{{ $order['service'] }}</span>
                            
                            @php
                                $badgeClass = match ($order['status']) {
                                    'in_progress' => 'bg-sky-50 text-sky-700 ring-1 ring-sky-200',
                                    'assigned' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
                                    'published' => 'bg-purple-50 text-purple-700 ring-1 ring-purple-200',
                                    'completed' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
                                    default => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
                                };
                            @endphp
                            <span class="badge {{ $badgeClass }} text-xs">
                                {{ $order['status_label'] }}
                            </span>

                            <span class="text-xs text-navy/50 ml-auto sm:ml-0">
                                Due: <strong class="text-navy">{{ $order['due_date'] }}</strong>
                            </span>
                        </div>

                        <!-- Target details banner -->
                        <div class="rounded-xl bg-canvas/60 p-4 border border-navy/5 grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                            <div>
                                <span class="text-navy/50 block font-semibold uppercase tracking-wider text-[10px]">Publisher Website</span>
                                <div class="mt-1 font-bold text-sm text-navy flex items-center gap-2">
                                    {{ $order['website'] }}
                                    <span class="rounded bg-brand/10 px-1.5 py-0.5 text-brand font-mono font-medium text-xs">DR {{ $order['domain_rating'] }}</span>
                                    <span class="rounded bg-navy/10 px-1.5 py-0.5 text-navy font-mono font-medium text-xs">DA {{ $order['domain_authority'] }}</span>
                                </div>
                                <span class="text-[11px] text-navy/60 block mt-0.5">Niche: {{ $order['niche'] }} · Traffic: {{ $order['traffic'] }}</span>
                            </div>

                            <div>
                                <span class="text-navy/50 block font-semibold uppercase tracking-wider text-[10px]">Anchor Text & Target URL</span>
                                <div class="mt-1 flex items-center gap-2">
                                    <span class="font-bold text-brand bg-white px-2 py-0.5 rounded ring-1 ring-navy/10 text-xs">
                                        "{{ $order['anchor_text'] }}"
                                    </span>
                                </div>
                                <a
                                    href="{{ $order['target_url'] }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="mt-1 text-xs text-navy/70 hover:text-brand flex items-center gap-1 font-mono truncate"
                                    title="{{ $order['target_url'] }}"
                                >
                                    <span>{{ $order['target_url'] }}</span>
                                    <svg class="h-3 w-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                    </svg>
                                </a>
                            </div>
                        </div>

                        <!-- Article Topic & Customer Requirements -->
                        <div class="text-xs text-navy/70 space-y-1.5">
                            <p><strong class="text-navy">Article Topic:</strong> {{ $order['article_topic'] }}</p>
                            <p>
                                <strong class="text-navy">Customer Requirements:</strong>
                                <span>{{ $order['requirements'] ?: 'No specific customer requirements provided.' }}</span>
                            </p>
                            @if ($order['notes'])
                                <p><strong class="text-navy">Staff Notes:</strong> <span class="italic text-navy/80">{{ $order['notes'] }}</span></p>
                            @endif
                            <p class="text-[11px] text-navy/50 pt-1">
                                Customer: <strong class="text-navy">{{ $order['customer'] }}</strong> ({{ $order['customer_email'] }}) ·
                                Assigned Staff: <strong class="text-brand">{{ $order['assigned_staff'] }}</strong> (via {{ $order['assigned_by'] ?? 'Admin' }})
                            </p>
                            @if ($order['published_url'])
                                <p class="text-[11px] text-navy/50">Published: <a href="{{ $order['published_url'] }}" class="text-brand" target="_blank" rel="noopener noreferrer">{{ $order['published_url'] }}</a> · Customer: {{ ucfirst(str_replace('_', ' ', $order['verification_status'] ?? 'pending')) }}</p>
                            @endif
                        </div>
                    </div>

                    <!-- Right: Update Assigned Work Status -->
                    <div class="lg:w-80 shrink-0 pt-3 lg:pt-0 lg:border-l lg:border-navy/10 lg:pl-6">
                        <div class="rounded-xl bg-canvas/40 p-4 border border-navy/10">
                            <p class="text-xs font-bold text-navy mb-2">Update Workflow Status</p>
                            <form action="{{ route('seo.orders.status', ['id' => $order['id']]) }}" method="POST" class="space-y-2.5">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="order_item_id" value="{{ $order['order_item_id'] }}">
                                @php
                                    $statusOptions = [
                                        'assigned' => 'Assigned',
                                        'in_progress' => 'In Progress',
                                        'published' => 'Published for customer approval',
                                    ];
                                    $currentStatusLabel = $statusOptions[$order['status']] ?? 'Assigned';
                                @endphp
                                <div class="relative w-full" data-status-dropdown>
                                    <input type="hidden" name="status" value="{{ $order['status'] }}" class="status-dropdown-input">
                                    <button
                                        type="button"
                                        aria-haspopup="listbox"
                                        aria-expanded="false"
                                        class="status-dropdown-trigger flex w-full items-center justify-between gap-2 rounded-xl border border-navy/15 bg-white px-3 py-2 text-left text-xs font-medium text-navy transition hover:border-navy/25 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                                    >
                                        <span class="status-dropdown-label truncate">{{ $currentStatusLabel }}</span>
                                        <svg class="status-dropdown-chevron h-4 w-4 shrink-0 text-navy/50 transition-transform duration-150" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                    <ul
                                        role="listbox"
                                        class="status-dropdown-menu hidden absolute left-0 right-0 z-30 mt-1.5 overflow-hidden rounded-2xl border border-navy/10 bg-white p-1.5 shadow-[0_18px_40px_-14px_rgba(15,23,42,0.25)] ring-1 ring-black/5"
                                    >
                                        @foreach ($statusOptions as $optValue => $optLabel)
                                            @php($isSelected = $order['status'] === $optValue)
                                            <li>
                                                <button
                                                    type="button"
                                                    role="option"
                                                    data-value="{{ $optValue }}"
                                                    data-label="{{ $optLabel }}"
                                                    @class([
                                                        'status-dropdown-option flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs transition',
                                                        'bg-brand/10 font-semibold text-brand' => $isSelected,
                                                        'font-medium text-navy hover:bg-[#F7F8FA] hover:text-brand' => ! $isSelected,
                                                    ])
                                                >
                                                    <span class="truncate">{{ $optLabel }}</span>
                                                    <svg @class(['status-dropdown-check h-3.5 w-3.5 shrink-0 text-brand', 'hidden' => ! $isSelected]) viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                                                    </svg>
                                                </button>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                                <input name="published_url" type="url" value="{{ $order['published_url'] }}" placeholder="Published URL, required when publishing" class="block w-full rounded-lg border border-navy/20 bg-white px-2.5 py-1.5 text-xs text-navy focus:border-brand focus:outline-none">
                                <textarea name="notes" rows="2" placeholder="Work notes (optional)" class="block w-full rounded-lg border border-navy/20 bg-white px-2.5 py-1.5 text-xs text-navy focus:border-brand focus:outline-none">{{ $order['notes'] }}</textarea>
                                <button type="submit" class="btn-primary w-full text-xs py-1.5">
                                    Save Status
                                </button>
                                <p class="text-[11px] leading-5 text-navy/55">
                                    @if ($order['article_status_label'])
                                        Blog: {{ $order['article_status_label'] }}.
                                    @else
                                        Write the blog from Articles.
                                    @endif
                                    An admin must approve it before SEO staff can publish.
                                </p>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="panel p-12 text-center">
                <div class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-canvas text-navy/40">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                    </svg>
                </div>
                <h3 class="mt-4 text-base font-bold text-navy">No Orders Found</h3>
                <p class="mt-1 text-xs text-navy/60">No orders match the current status filter or search query.</p>
                <a href="{{ route('seo.assigned-orders') }}" class="btn-primary mt-4 inline-flex text-xs">
                    Reset Filter
                </a>
            </div>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script>
    (() => {
        const dropdowns = document.querySelectorAll('[data-status-dropdown]');
        const closeAll = (except = null) => {
            dropdowns.forEach((dd) => {
                if (dd === except) return;
                dd.querySelector('.status-dropdown-menu')?.classList.add('hidden');
                dd.querySelector('.status-dropdown-trigger')?.setAttribute('aria-expanded', 'false');
                dd.querySelector('.status-dropdown-chevron')?.classList.remove('rotate-180');
            });
        };

        dropdowns.forEach((dd) => {
            const input = dd.querySelector('.status-dropdown-input');
            const trigger = dd.querySelector('.status-dropdown-trigger');
            const labelEl = dd.querySelector('.status-dropdown-label');
            const chevron = dd.querySelector('.status-dropdown-chevron');
            const menu = dd.querySelector('.status-dropdown-menu');
            const options = dd.querySelectorAll('.status-dropdown-option');

            trigger.addEventListener('click', (e) => {
                e.stopPropagation();
                const isOpen = !menu.classList.contains('hidden');
                closeAll(dd);
                menu.classList.toggle('hidden', isOpen);
                trigger.setAttribute('aria-expanded', String(!isOpen));
                chevron.classList.toggle('rotate-180', !isOpen);
            });

            options.forEach((opt) => {
                opt.addEventListener('click', () => {
                    input.value = opt.dataset.value;
                    labelEl.textContent = opt.dataset.label;
                    options.forEach((o) => {
                        const active = o === opt;
                        o.classList.toggle('bg-brand/10', active);
                        o.classList.toggle('text-brand', active);
                        o.classList.toggle('font-semibold', active);
                        o.classList.toggle('font-medium', !active);
                        o.classList.toggle('text-navy', !active);
                        o.querySelector('.status-dropdown-check')?.classList.toggle('hidden', !active);
                    });
                    closeAll();
                });
            });
        });

        document.addEventListener('click', () => closeAll());
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeAll();
        });
    })();
</script>
@endpush
