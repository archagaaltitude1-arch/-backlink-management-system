<header @class([
    'sticky top-0 z-50 flex h-16 items-center justify-between gap-4 border-b px-4 shadow-sm sm:px-6',
    'border-[#9AB4CE]/75 bg-[#CDDCEB]/90 text-[#102436] backdrop-blur-xl' => ($isAccountPage ?? false),
    'border-navy/10 bg-white' => ! ($isAccountPage ?? false),
])>
    <div class="flex min-w-0 items-center gap-3">
        @auth
            <button
                type="button"
                id="sidebar-toggle"
                @class([
                    'inline-flex h-10 items-center justify-center gap-2 rounded-xl text-navy hover:bg-canvas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand',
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
            <p class="truncate font-display text-sm font-semibold text-navy">@yield('title', $portal ?? 'Dashboard')</p>
            <p class="truncate text-xs text-navy/55">{{ $portal ?? 'Workspace' }}</p>
        </div>
    </div>

    @unless ($isAccountPage ?? false)
    <div class="flex items-center gap-3">
        <div class="hidden text-right sm:block">
            <p class="text-sm font-medium text-navy">{{ $userName ?? 'User' }}</p>
            <p class="text-xs text-navy/55">{{ $userRole ?? ($portal ?? 'Member') }}</p>
        </div>
        @if (($portal ?? null) === 'Admin')
            <a href="{{ route('admin.notifications') }}" class="relative grid h-10 w-10 place-items-center rounded-xl text-navy hover:bg-canvas" aria-label="Admin notifications">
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
                <button class="btn rounded-xl text-sm text-navy hover:bg-canvas" type="submit">Sign out</button>
            </form>
        @elseif (! request()->routeIs('auth.login', 'auth.register'))
            <a class="btn rounded-xl text-sm text-navy hover:bg-canvas" href="{{ route('auth.login') }}">Sign in</a>
        @endauth
    </div>
    @endunless
</header>
