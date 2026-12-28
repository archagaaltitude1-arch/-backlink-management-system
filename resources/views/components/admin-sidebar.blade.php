@php
    $icons = [
        'dashboard' => ['M4 4h7v7H4z', 'M13 4h7v7h-7z', 'M4 13h7v7H4z', 'M13 13h7v7h-7z'],
        'customers' => ['M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2', 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8', 'M22 21v-2a4 4 0 0 0-3-3.87', 'M16 3.13a4 4 0 0 1 0 7.75'],
        'staff' => ['M4 5h16v14H4z', 'M8 12a2 2 0 1 0 0-4 2 2 0 0 0 0 4', 'M12 9h5', 'M12 13h5', 'M8 15h5'],
        'websites' => ['M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18', 'M3 12h18', 'M12 3c2.6 2.6 3.8 5.6 3.8 9s-1.2 6.4-3.8 9c-2.6-2.6-3.8-5.6-3.8-9S9.4 5.6 12 3'],
        'services' => ['M8 7V5h8v2', 'M4 7h16v12H4z', 'M4 12h16'],
        'niche' => ['M3 12V4h8l9 9-8 8-9-9z', 'M7.5 7.5h.01'],
        'package' => ['M12 3 20 7.5v9L12 21 4 16.5v-9L12 3z', 'M12 12l8-4.5', 'M12 12v9', 'M12 12 4 7.5'],
        'coupon' => ['M4 8h16v8H4z', 'M8 8v8', 'M9 12h.01'],
        'orders' => ['M9 3h6v4H9z', 'M8 5H6v15h12V5h-2', 'M9 12h6', 'M9 16h4'],
        'articles' => ['M7 3h7l5 5v13H7z', 'M14 3v5h5', 'M10 13h6', 'M10 17h6'],
        'payments' => ['M3 6h18v12H3z', 'M3 10h18', 'M7 15h5'],
        'reports' => ['M4 19V9', 'M10 19V5', 'M16 19v-6', 'M22 19H2'],
        'performance' => ['M4 19V10', 'M9 19V5', 'M14 19v-7', 'M19 19V8'],
        'settings' => ['M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7', 'M12 2.5v2.5', 'M12 19v2.5', 'M2.5 12H5', 'M19 12h2.5', 'M5.4 5.4l1.8 1.8', 'M16.8 16.8l1.8 1.8', 'M18.6 5.4l-1.8 1.8', 'M7.2 16.8l-1.8 1.8'],
        'roles' => ['M12 3l8 4v5c0 5-3.5 7.5-8 9-4.5-1.5-8-4-8-9V7l8-4z'],
    ];

    $navigation = [
        ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => 'dashboard'],
        ['label' => 'Customer Management', 'route' => 'admin.customers', 'icon' => 'customers'],
        ['label' => 'Staff Management', 'route' => 'admin.staff', 'icon' => 'staff'],
        ['label' => 'SEO Staff Performance', 'route' => 'admin.staff-performance', 'icon' => 'performance'],
        ['label' => 'Roles & Permissions', 'route' => 'admin.roles', 'icon' => 'roles'],
        ['label' => 'Website Management', 'route' => 'admin.websites', 'icon' => 'websites'],
        ['label' => 'Service Management', 'route' => 'admin.services', 'icon' => 'services'],
        ['label' => 'Niche Management', 'route' => 'admin.niches', 'icon' => 'niche'],
        ['label' => 'Package Management', 'route' => 'admin.packages', 'icon' => 'package'],
        ['label' => 'Coupon Management', 'route' => 'admin.coupons', 'icon' => 'coupon'],
        ['label' => 'Order Management', 'route' => 'admin.orders', 'icon' => 'orders'],
        ['label' => 'Blog Approvals', 'route' => 'admin.articles', 'icon' => 'articles'],
        ['label' => 'Payment Management', 'route' => 'admin.payments', 'icon' => 'payments'],
        ['label' => 'Reports & Analytics', 'route' => 'admin.reports', 'icon' => 'reports'],
        [
            'label' => 'Settings',
            'icon' => 'settings',
            'children' => [
                ['label' => 'Account', 'route' => 'admin.settings'],
                ['label' => 'Global Settings', 'route' => 'admin.global-settings'],
                ['label' => 'Email Settings', 'route' => 'admin.email-settings'],
                ['label' => 'Error Logs', 'route' => 'admin.error-logs'],
            ],
        ],
    ];
@endphp

<aside
    id="app-sidebar"
    data-sidebar-breakpoint="768"
    class="admin-sidebar fixed top-16 bottom-0 left-0 z-40 flex w-64 max-w-64 -translate-x-full flex-col overflow-hidden bg-[linear-gradient(180deg,#0D0F12_0%,#14171C_55%,#0E1014_100%)] text-white shadow-[10px_0_32px_-12px_rgba(0,0,0,0.65)] transition-transform duration-200 ease-out md:sticky md:top-0 md:bottom-auto md:h-dvh md:shrink-0 md:translate-x-0 md:self-start"
>
    <div class="pointer-events-none absolute inset-x-0 top-0 h-44 bg-[radial-gradient(ellipse_at_20%_0%,rgba(255,73,23,0.18),transparent_68%)]" aria-hidden="true"></div>
    <div class="relative flex h-16 min-w-0 shrink-0 items-center overflow-hidden border-b border-white/10 px-4">
        <a href="{{ route('admin.dashboard') }}" class="flex min-w-0 items-center focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#FF4917]" aria-label="LinksBee">
            <img src="{{ asset('images/brand/linksbee-logo-on-dark.png') }}?v=2" alt="LinksBee" width="1024" height="341" class="h-9 w-auto max-w-[12.5rem] object-contain">
        </a>
    </div>

    <nav class="relative min-h-0 flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="Admin">
        <p class="px-3 pb-2 text-[11px] font-semibold tracking-wider text-[#7F99B0] uppercase">Menu</p>
        @foreach ($navigation as $item)
            @if (! empty($item['children']))
                <div class="pt-1">
                    <p class="flex items-center gap-3 px-3 py-2.5 text-sm font-medium text-white/50">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            @foreach ($icons[$item['icon']] ?? [] as $path)
                                <path d="{{ $path }}" />
                            @endforeach
                        </svg>
                        <span>{{ $item['label'] }}</span>
                    </p>
                    @foreach ($item['children'] as $child)
                        <a
                            href="{{ route($child['route']) }}"
                            @class([
                                'flex items-center rounded-xl py-2 pr-3 pl-11 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917]',
                                'bg-gradient-to-r from-[#FF4917]/22 via-[#FF4917]/10 to-white/[0.04] font-semibold text-white ring-1 ring-[#FF4917]/35' => request()->routeIs($child['route'], $child['route'].'.*'),
                                'text-[#B8C9D8] hover:bg-white/[0.08] hover:text-white' => ! request()->routeIs($child['route'], $child['route'].'.*'),
                            ])
                            @if (request()->routeIs($child['route'], $child['route'].'.*')) aria-current="page" @endif
                        >{{ $child['label'] }}</a>
                    @endforeach
                </div>
            @else
                <a
                    href="{{ route($item['route']) }}"
                    @class([
                        'group relative flex items-center gap-3 rounded-xl py-1.5 pr-3 pl-1.5 text-sm transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917]',
                        'bg-gradient-to-r from-[#FF4917]/22 via-[#FF4917]/10 to-white/[0.04] font-semibold text-white ring-1 ring-[#FF4917]/35 shadow-[0_10px_22px_-14px_rgba(255,73,23,0.65)]' => request()->routeIs($item['route'], $item['route'].'.*'),
                        'font-medium text-[#B8C9D8] hover:bg-white/[0.08] hover:text-white' => ! request()->routeIs($item['route'], $item['route'].'.*'),
                    ])
                    @if (request()->routeIs($item['route'], $item['route'].'.*')) aria-current="page" @endif
                >
                    <span @class([
                        'grid size-8 shrink-0 place-items-center rounded-lg',
                        'bg-[#FF4917] text-white shadow-[0_6px_14px_-4px_rgba(255,73,23,0.65)]' => request()->routeIs($item['route'], $item['route'].'.*'),
                        'bg-white/[0.08] text-[#9BB3C8] group-hover:bg-white/[0.14] group-hover:text-white' => ! request()->routeIs($item['route'], $item['route'].'.*'),
                    ])>
                        <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            @foreach ($icons[$item['icon']] ?? [] as $path)
                                <path d="{{ $path }}" />
                            @endforeach
                        </svg>
                    </span>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endif
        @endforeach
    </nav>

    <div class="relative min-w-0 shrink-0 overflow-hidden border-t border-white/10 px-3 py-3.5">
        <div class="flex items-center gap-3 rounded-xl bg-white/[0.06] px-3 py-2.5 ring-1 ring-white/10">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-gradient-to-br from-[#FF4917] to-[#D63A10] text-sm font-bold text-white shadow-[0_6px_14px_-4px_rgba(255,73,23,0.65)]" aria-hidden="true">{{ strtoupper(substr($userName ?? 'A', 0, 1)) }}</span>
            <span class="min-w-0">
                <span class="block truncate text-sm font-semibold text-white">{{ $userName ?? 'Admin User' }}</span>
                <span class="mt-0.5 block text-xs text-[#8FA8BE]">Admin account</span>
            </span>
        </div>
    </div>
</aside>
