@php
    $icons = [
        'dashboard' => ['M4 4h7v7H4z', 'M13 4h7v7h-7z', 'M4 13h7v7H4z', 'M13 13h7v7h-7z'],
        'assigned' => ['M9 3h6v4H9z', 'M8 5H6v15h12V5h-2', 'M9 12h6', 'M9 16h4'],
        'articles' => ['M7 3h7l5 5v13H7z', 'M14 3v5h5', 'M10 13h6', 'M10 17h6'],
        'submissions' => ['M22 2 11 13', 'M22 2l-7 20-4-9-9-4 20-7'],
        'completed' => ['M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18', 'M8 12l2.5 2.5L16 9'],
    ];

    $navigation = [
        ['label' => 'Dashboard', 'route' => 'seo.dashboard', 'icon' => 'dashboard'],
        ['label' => 'Assigned Orders', 'route' => 'seo.assigned-orders', 'icon' => 'assigned'],
        ['label' => 'Articles', 'route' => 'seo.articles', 'icon' => 'articles'],
        ['label' => 'Submissions', 'route' => 'seo.submissions', 'icon' => 'submissions'],
        ['label' => 'Completed Orders', 'route' => 'seo.completed-orders', 'icon' => 'completed'],
    ];
@endphp

<aside
    id="app-sidebar"
    data-sidebar-breakpoint="768"
    class="admin-sidebar fixed top-16 bottom-0 left-0 z-40 flex w-64 max-w-64 -translate-x-full flex-col overflow-hidden bg-[linear-gradient(180deg,#0D0F12_0%,#14171C_55%,#0E1014_100%)] text-white shadow-[10px_0_32px_-12px_rgba(0,0,0,0.65)] transition-transform duration-200 ease-out md:sticky md:top-0 md:bottom-auto md:h-dvh md:shrink-0 md:translate-x-0 md:self-start"
>
    <div class="pointer-events-none absolute inset-x-0 top-0 h-44 bg-[radial-gradient(ellipse_at_20%_0%,rgba(255,73,23,0.18),transparent_68%)]" aria-hidden="true"></div>
    <div class="relative flex h-16 min-w-0 shrink-0 items-center overflow-hidden border-b border-white/10 px-4">
        <a href="{{ route('seo.dashboard') }}" class="flex min-w-0 items-center focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#FF4917]" aria-label="LinksBee">
            <img src="{{ asset('images/brand/linksbee-logo-on-dark.png') }}?v=2" alt="LinksBee" width="1024" height="341" class="h-9 w-auto max-w-[12.5rem] object-contain">
        </a>
    </div>

    <nav class="relative min-h-0 flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="SEO team">
        <p class="px-3 pb-2 text-[11px] font-semibold tracking-wider text-[#7F99B0] uppercase">Menu</p>
        @foreach ($navigation as $item)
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
        @endforeach
    </nav>

    <div class="relative min-w-0 shrink-0 overflow-hidden border-t border-white/10 px-3 py-3.5">
        <div class="flex items-center justify-between gap-2 rounded-xl bg-white/[0.06] px-3 py-2.5 ring-1 ring-white/10">
            <a href="{{ route('seo.profile') }}" class="flex min-w-0 items-center gap-3 group">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-gradient-to-br from-[#FF4917] to-[#D63A10] text-sm font-bold text-white shadow-[0_6px_14px_-4px_rgba(255,73,23,0.65)]" aria-hidden="true">{{ strtoupper(substr($userName ?? 'S', 0, 1)) }}</span>
                <span class="min-w-0">
                    <span class="block truncate text-sm font-semibold text-white group-hover:text-[#ff9d7f] transition">{{ $userName ?? 'SEO User' }}</span>
                    <span class="mt-0.5 block text-xs text-[#8FA8BE]">SEO Operations</span>
                </span>
            </a>
            <form action="{{ route('seo.logout') }}" method="POST">
                @csrf
                <button
                    type="submit"
                    title="Sign Out"
                    class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-white/10 text-[#B8C9D8] hover:bg-[#FF4917] hover:text-white transition"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                </button>
            </form>
        </div>
    </div>
</aside>
