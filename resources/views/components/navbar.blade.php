<header @class([
    'sticky top-0 z-50 flex h-16 items-center justify-between gap-4 border-b px-4 sm:px-6',
    'border-white/10 bg-[#171B20] text-white shadow-[0_12px_34px_-18px_rgba(0,0,0,0.65)]' => ($portal ?? null) === 'Admin',
    'border-white/10 bg-[#12151A]/92 text-white backdrop-blur-xl' => ($isAccountPage ?? false) && ($portal ?? null) !== 'Admin',
    'border-navy/10 bg-white shadow-sm' => ! ($isAccountPage ?? false) && ($portal ?? null) !== 'Admin',
])>
    @if (($portal ?? null) === 'Admin')
        <div class="pointer-events-none absolute inset-x-0 top-0 h-[3px] bg-gradient-to-r from-[#FF4917] via-[#FF8A5C] to-[#FF4917]" aria-hidden="true"></div>
    @endif
    <div class="flex min-w-0 items-center gap-3">
        @auth
            <button
                type="button"
                id="sidebar-toggle"
                @class([
                    'inline-flex h-10 items-center justify-center gap-2 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand',
                    'text-white hover:bg-white/10' => ($portal ?? null) === 'Admin',
                    'text-navy hover:bg-canvas' => ($portal ?? null) !== 'Admin',
                    'md:hidden' => ($portal ?? null) === 'Admin',
                    'lg:hidden' => ($portal ?? null) !== 'Admin',
                ])
                aria-controls="app-sidebar"
                aria-expanded="false"
                aria-label="Open navigation"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16" />
                </svg>
                <span class="text-sm font-medium">Menu</span>
            </button>
        @endauth
        <div class="min-w-0">
            <p @class(['truncate font-display text-sm font-semibold', 'text-white' => ($portal ?? null) === 'Admin', 'text-navy' => ($portal ?? null) !== 'Admin'])>@yield('title', $portal ?? 'Dashboard')</p>
            <p @class(['truncate text-xs', 'text-white/55' => ($portal ?? null) === 'Admin', 'text-navy/55' => ($portal ?? null) !== 'Admin'])>{{ $portal ?? 'Workspace' }}</p>
        </div>
    </div>

    @unless ($isAccountPage ?? false)
    <div class="flex items-center gap-3">
        <div class="hidden text-right sm:block">
            <p @class(['text-sm font-medium', 'text-white' => ($portal ?? null) === 'Admin', 'text-navy' => ($portal ?? null) !== 'Admin'])>{{ $userName ?? 'User' }}</p>
            <p @class(['text-xs', 'text-white/55' => ($portal ?? null) === 'Admin', 'text-navy/55' => ($portal ?? null) !== 'Admin'])>{{ $userRole ?? ($portal ?? 'Member') }}</p>
        </div>
        @if (($portal ?? null) === 'Admin')
            <a href="{{ route('admin.notifications') }}" class="relative grid h-10 w-10 place-items-center rounded-xl text-white hover:bg-white/10" aria-label="Admin notifications">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true">
                    <path d="M6 8a6 6 0 0 1 12 0c0 7 3 7 3 9H3c0-2 3-2 3-9" />
                    <path d="M10 21h4" />
                </svg>
                @if (($adminUnreadNotifications ?? 0) > 0)
                    <span class="absolute top-1 right-1 grid h-4 min-w-4 place-items-center rounded-full bg-brand px-1 text-[10px] font-semibold text-white">{{ $adminUnreadNotifications }}</span>
                @endif
            </a>
        @endif
        @if (($portal ?? null) === 'Admin' && ! empty($adminPhotoUrl))
            <img src="{{ $adminPhotoUrl }}" alt="" class="h-10 w-10 rounded-full object-cover">
        @else
            <span class="grid h-10 w-10 place-items-center rounded-full bg-navy text-sm font-semibold text-white" aria-hidden="true">
                {{ strtoupper(substr($userName ?? 'U', 0, 1)) }}
            </span>
        @endif
        @auth
            <form method="POST" action="{{ route(match ($portal ?? null) { 'Admin' => 'logout', 'SEO Team' => 'seo.logout', default => 'auth.logout' }) }}">
                @csrf
                <button @class(['rounded-xl text-sm', 'inline-flex min-h-10 items-center px-3 font-semibold text-white/80 hover:bg-white/10 hover:text-white' => ($portal ?? null) === 'Admin', 'btn text-navy hover:bg-canvas' => ($portal ?? null) !== 'Admin']) type="submit">Sign out</button>
            </form>
        @elseif (! request()->routeIs('auth.login', 'auth.register'))
            <a class="btn rounded-xl text-sm text-navy hover:bg-canvas" href="{{ route('auth.login') }}">Sign in</a>
        @endauth
    </div>
    @endunless
</header>
