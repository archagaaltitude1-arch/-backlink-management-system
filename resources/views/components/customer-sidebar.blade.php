@php
    $icons = [
        'dashboard' => ['M4 4h7v7H4z', 'M13 4h7v7h-7z', 'M4 13h7v7H4z', 'M13 13h7v7h-7z'],
        'orders' => ['M9 3h6v4H9z', 'M8 5H6v15h12V5h-2', 'M9 12h6', 'M9 16h4'],
        'services' => ['M8 7V5h8v2', 'M4 7h16v12H4z', 'M4 12h16'],
        'invoices' => ['M6 3h9l4 4v14H6z', 'M14 3v5h5', 'M9 13h7', 'M9 17h7'],
        'coupons' => ['M4 8h16v8H4z', 'M8 8v8', 'M12 10v4'],
        'websites' => ['M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18', 'M3 12h18', 'M12 3c2.6 2.6 3.8 5.6 3.8 9s-1.2 6.4-3.8 9c-2.6-2.6-3.8-5.6-3.8-9S9.4 3 12 3'],
        'payments' => ['M3 6h18v12H3z', 'M3 10h18', 'M7 15h5'],
        'notifications' => ['M6 8a6 6 0 0 1 12 0c0 7 3 7 3 9H3c0-2 3-2 3-9', 'M10 21h4'],
        'profile' => ['M20 21a8 8 0 0 0-16 0', 'M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8'],
        'security' => ['M12 3 20 7v5c0 5-3.5 7.5-8 9-4.5-1.5-8-4-8-9V7z', 'm9 12 2 2 4-4'],
        'logout' => ['M10 4H4v16h6', 'm14 8 4 4-4 4', 'M18 12H9'],
    ];

    $navigation = [
        ['label' => 'Dashboard', 'route' => 'customer.dashboard', 'icon' => 'dashboard'],
        ['label' => 'My orders', 'route' => 'orders.index', 'icon' => 'orders'],
        ['label' => 'Explore services', 'route' => 'customer.services', 'icon' => 'services'],
        ['label' => 'Invoices', 'route' => 'customer.invoices', 'icon' => 'invoices'],
        ['label' => 'Coupons', 'route' => 'customer.coupons', 'icon' => 'coupons'],
        ['label' => 'Saved websites', 'route' => 'customer.saved-websites', 'icon' => 'websites'],
        ['label' => 'Payment methods', 'route' => 'customer.payment-methods', 'icon' => 'payments'],
        ['label' => 'Notifications', 'route' => 'customer.notifications', 'icon' => 'notifications'],
        ['label' => 'Account details', 'route' => 'customer.profile', 'icon' => 'profile'],
        ['label' => 'Security settings', 'route' => 'customer.profile', 'icon' => 'security', 'fragment' => '#security-settings'],
    ];

    $user = auth()->user();
    $userName = $user?->name ?? 'Customer';
    $unreadNotificationCount = $unreadNotificationCount ?? $user?->unreadNotifications()->count() ?? 0;
@endphp

<aside
    id="app-sidebar"
    data-sidebar-breakpoint="1024"
    class="fixed inset-y-0 left-0 z-[60] flex h-dvh w-72 max-w-[85vw] -translate-x-full flex-col overflow-hidden border-r border-white/12 bg-[linear-gradient(180deg,#183247_0%,#1E3F57_54%,#162E41_100%)] text-white shadow-2xl transition-transform duration-200 ease-out lg:w-64 lg:max-w-64 lg:translate-x-0 lg:shadow-[10px_0_32px_-12px_rgba(14,32,48,0.45)]"
    aria-label="Customer navigation"
>
    <div class="pointer-events-none absolute inset-x-0 top-0 h-44 bg-[radial-gradient(ellipse_at_20%_0%,rgba(255,73,23,0.18),transparent_68%)]" aria-hidden="true"></div>
    <div class="relative flex h-16 shrink-0 items-center justify-between gap-2 border-b border-white/10 px-4">
        <a href="{{ route('home') }}" class="flex min-w-0 items-center overflow-hidden rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#FF4917]" aria-label="LinksBee">
            <img src="{{ asset('images/brand/linksbee-logo-on-dark.png') }}?v=2" alt="LinksBee" width="165" height="36" class="block h-8 w-auto max-w-[11.5rem] min-w-0 object-contain object-left sm:h-9">
        </a>
        <button type="button" id="sidebar-close" class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-white/70 hover:bg-white/10 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917] lg:hidden" aria-label="Close menu">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" /></svg>
        </button>
    </div>

    <nav class="relative min-h-0 flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="Customer account">
        <p class="px-3 pb-2 text-[11px] font-semibold tracking-wider text-[#7F99B0] uppercase">Your account</p>
        @foreach ($navigation as $item)
            @php
                $isOrderPage = $item['route'] === 'orders.index' && request()->routeIs('orders.index', 'orders.show', 'orders.payment', 'orders.thanks');
                $isCurrent = $item['route'] === 'customer.profile'
                    ? request()->routeIs('customer.profile') && empty($item['fragment'])
                    : ($isOrderPage || request()->routeIs($item['route']));
            @endphp
            <a
                href="{{ route($item['route']).($item['fragment'] ?? '') }}"
                @class([
                    'group relative flex min-h-11 items-center gap-3 rounded-xl px-2.5 py-2 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917]',
                    'bg-gradient-to-r from-[#FF4917]/22 via-[#FF4917]/10 to-white/[0.04] font-semibold text-white ring-1 ring-[#FF4917]/35 shadow-[0_10px_22px_-14px_rgba(255,73,23,0.65)] before:absolute before:inset-y-2 before:left-0 before:w-1 before:rounded-full before:bg-[#FF4917]' => $isCurrent,
                    'text-[#B8C9D8] hover:bg-white/[0.08] hover:text-white' => ! $isCurrent,
                ])
                @if ($isCurrent) aria-current="page" @endif
            >
                <span @class(['grid h-8 w-8 shrink-0 place-items-center rounded-lg transition-colors', 'bg-[#FF4917] text-white shadow-[0_6px_14px_-4px_rgba(255,73,23,0.65)]' => $isCurrent, 'bg-white/[0.08] text-[#9BB3C8] group-hover:bg-white/[0.14] group-hover:text-white' => ! $isCurrent]) aria-hidden="true">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        @foreach ($icons[$item['icon']] ?? [] as $path)
                            <path d="{{ $path }}" />
                        @endforeach
                    </svg>
                </span>
                <span>{{ $item['label'] }}</span>
                @if ($item['route'] === 'customer.notifications' && $unreadNotificationCount > 0)
                    <span class="ml-auto inline-flex min-w-5 items-center justify-center rounded-full bg-[#FF4917] px-1.5 py-0.5 text-[11px] font-semibold leading-none text-white" aria-label="{{ $unreadNotificationCount }} unread notifications">{{ $unreadNotificationCount }}</span>
                @endif
            </a>
        @endforeach
    </nav>

    <div class="relative shrink-0 border-t border-white/10 px-3.5 py-3.5">
        <div class="flex items-center gap-3 rounded-xl bg-white/[0.06] px-3 py-2.5 ring-1 ring-white/10">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-gradient-to-br from-[#FF4917] to-[#D63A10] font-display text-sm font-bold text-white shadow-[0_6px_14px_-4px_rgba(255,73,23,0.65)]" aria-hidden="true">{{ mb_strtoupper(mb_substr($userName, 0, 1)) }}</span>
            <span class="min-w-0">
                <span class="block truncate text-sm font-semibold text-white">{{ $userName }}</span>
                <span class="mt-0.5 block text-xs text-[#8FA8BE]">Customer account</span>
            </span>
        </div>
    </div>

    <div class="shrink-0 border-t border-white/10 p-3">
        <form method="POST" action="{{ route('auth.logout') }}">
            @csrf
            <button type="submit" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-white/75 transition hover:bg-white/10 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917]">
                <svg class="h-5 w-5 shrink-0 text-white/60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    @foreach ($icons['logout'] as $path)
                        <path d="{{ $path }}" />
                    @endforeach
                </svg>
                <span>Logout</span>
            </button>
        </form>
    </div>
</aside>
