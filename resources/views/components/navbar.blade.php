@php
    $isDarkShell = in_array($portal ?? null, ['Admin', 'SEO Team'], true);
@endphp
<header @class([
    'sticky top-0 z-50 flex h-16 items-center justify-between gap-2 border-b px-3 sm:gap-4 sm:px-6',
    'border-white/10 bg-[#171B20] text-white shadow-[0_12px_34px_-18px_rgba(0,0,0,0.65)]' => $isDarkShell,
    'border-white/10 bg-[#12151A]/92 text-white backdrop-blur-xl' => ($isAccountPage ?? false) && ! $isDarkShell,
    'border-navy/10 bg-white shadow-sm' => ! ($isAccountPage ?? false) && ! $isDarkShell,
])>
    @if ($isDarkShell)
        <div class="pointer-events-none absolute inset-x-0 top-0 h-[3px] bg-gradient-to-r from-[#FF4917] via-[#FF8A5C] to-[#FF4917]" aria-hidden="true"></div>
    @endif
    <div class="flex min-w-0 items-center gap-2 sm:gap-3">
        @auth
            <button
                type="button"
                id="sidebar-toggle"
                @class([
                    'inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-xl px-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand sm:px-0',
                    'text-white hover:bg-white/10' => $isDarkShell,
                    'text-navy hover:bg-canvas' => ! $isDarkShell,
                    'md:hidden' => $isDarkShell,
                    'lg:hidden' => ! $isDarkShell,
                ])
                aria-controls="app-sidebar"
                aria-expanded="false"
                aria-label="Open navigation"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16" />
                </svg>
                <span class="hidden text-sm font-medium sm:inline">Menu</span>
            </button>
        @endauth
        <div @class(['min-w-0', 'hidden sm:block' => $isDarkShell])>
            <p @class(['truncate font-display text-sm font-semibold', 'text-white' => $isDarkShell, 'text-navy' => ! $isDarkShell])>@yield('title', $portal ?? 'Dashboard')</p>
            <p @class(['truncate text-xs', 'text-white/55' => $isDarkShell, 'text-navy/55' => ! $isDarkShell])>{{ $portal ?? 'Workspace' }}</p>
        </div>
    </div>

    @unless ($isAccountPage ?? false)
    <div class="flex shrink-0 items-center gap-1 sm:gap-3">
        <div class="hidden text-right sm:block">
            <p @class(['text-sm font-medium', 'text-white' => $isDarkShell, 'text-navy' => ! $isDarkShell])>{{ $userName ?? 'User' }}</p>
            <p @class(['text-xs', 'text-white/55' => $isDarkShell, 'text-navy/55' => ! $isDarkShell])>{{ $userRole ?? ($portal ?? 'Member') }}</p>
        </div>
        @if (($portal ?? null) === 'Admin')
            <a href="{{ route('admin.notifications') }}" class="relative grid h-10 w-10 shrink-0 place-items-center rounded-xl text-white hover:bg-white/10" aria-label="Admin notifications">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true">
                    <path d="M6 8a6 6 0 0 1 12 0c0 7 3 7 3 9H3c0-2 3-2 3-9" />
                    <path d="M10 21h4" />
                </svg>
                @if (($adminUnreadNotifications ?? 0) > 0)
                    <span class="absolute top-0.5 right-0.5 grid h-4 min-w-4 place-items-center rounded-full bg-brand px-1 text-[10px] font-semibold text-white">{{ $adminUnreadNotifications > 9 ? '9+' : $adminUnreadNotifications }}</span>
                @endif
            </a>
        @elseif (($portal ?? null) === 'SEO Team')
            @php
                $seoUser = auth()->user();
                $seoUnreadCount = $seoUser ? $seoUser->unreadNotifications()->count() : 0;
                $seoNotifications = $seoUser ? $seoUser->notifications()->latest()->take(5)->get() : collect();
            @endphp
            <div class="relative" id="seo-notification-wrapper">
                <button
                    type="button"
                    id="seo-notification-trigger"
                    aria-haspopup="true"
                    aria-expanded="false"
                    aria-label="SEO notifications"
                    class="relative grid h-10 w-10 shrink-0 place-items-center rounded-xl text-white hover:bg-white/10 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917]"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true">
                        <path d="M6 8a6 6 0 0 1 12 0c0 7 3 7 3 9H3c0-2 3-2 3-9" />
                        <path d="M10 21h4" />
                    </svg>
                    @if ($seoUnreadCount > 0)
                        <span id="seo-notification-badge" class="absolute top-0.5 right-0.5 grid h-4 min-w-4 place-items-center rounded-full bg-[#FF4917] px-1 text-[10px] font-semibold text-white">{{ $seoUnreadCount > 9 ? '9+' : $seoUnreadCount }}</span>
                    @endif
                </button>
                <div
                    id="seo-notification-popup"
                    class="hidden absolute right-0 z-50 mt-2 w-80 overflow-hidden rounded-2xl border border-navy/10 bg-white text-navy shadow-[0_20px_48px_-14px_rgba(15,23,42,0.3)] ring-1 ring-black/5"
                >
                    <div class="flex items-center justify-between gap-2 border-b border-navy/10 bg-[#F7F8FA] px-4 py-3">
                        <div class="flex items-center gap-2">
                            <p class="text-xs font-bold uppercase tracking-wider text-navy">Notifications</p>
                            @if ($seoUnreadCount > 0)
                                <span id="seo-notification-pill" class="rounded-full bg-[#FF4917]/10 px-2 py-0.5 text-[11px] font-semibold text-[#FF4917]">{{ $seoUnreadCount }} new</span>
                            @endif
                        </div>
                        @if ($seoUnreadCount > 0)
                            <button
                                type="button"
                                id="seo-notification-clear"
                                class="text-[11px] font-semibold text-navy/60 hover:text-[#FF4917] transition"
                            >
                                Clear all
                            </button>
                        @endif
                    </div>
                    <div class="max-h-72 divide-y divide-navy/10 overflow-y-auto">
                        @forelse ($seoNotifications as $notification)
                            @php($data = is_array($notification->data) ? $notification->data : [])
                            <a href="{{ route('seo.assigned-orders') }}" class="block px-4 py-3 transition hover:bg-[#F7F8FA]">
                                <p class="text-xs font-semibold text-navy">{{ $data['title'] ?? $data['message'] ?? 'Order update' }}</p>
                                @if (! empty($data['body']))
                                    <p class="mt-0.5 line-clamp-2 text-[11px] text-navy/60">{{ $data['body'] }}</p>
                                @endif
                                <p class="mt-1 text-[10px] text-navy/45">{{ $notification->created_at?->diffForHumans() }}</p>
                            </a>
                        @empty
                            <div class="px-4 py-6 text-center">
                                <p class="text-xs font-medium text-navy/60">No notifications yet.</p>
                                <p class="mt-1 text-[11px] text-navy/45">Assigned order updates will appear here.</p>
                            </div>
                        @endforelse
                    </div>
                    <div class="border-t border-navy/10 bg-[#F7F8FA] px-4 py-2.5 text-center">
                        <a href="{{ route('seo.assigned-orders') }}" class="text-xs font-semibold text-[#FF4917] hover:underline">View assigned orders &rarr;</a>
                    </div>
                </div>
            </div>
            <script>
                (() => {
                    const wrap = document.getElementById('seo-notification-wrapper');
                    if (!wrap) return;
                    const trigger = document.getElementById('seo-notification-trigger');
                    const popup = document.getElementById('seo-notification-popup');
                    const closePopup = () => {
                        popup.classList.add('hidden');
                        trigger.setAttribute('aria-expanded', 'false');
                    };
                    trigger.addEventListener('click', (e) => {
                        e.stopPropagation();
                        const isOpen = !popup.classList.contains('hidden');
                        popup.classList.toggle('hidden', isOpen);
                        trigger.setAttribute('aria-expanded', String(!isOpen));
                    });
                    const clearBtn = document.getElementById('seo-notification-clear');
                    const badge = document.getElementById('seo-notification-badge');
                    const pill = document.getElementById('seo-notification-pill');
                    if (clearBtn) {
                        clearBtn.addEventListener('click', async (e) => {
                            e.stopPropagation();
                            clearBtn.disabled = true;
                            try {
                                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                                const res = await fetch('{{ route('seo.notifications.read-all') }}', {
                                    method: 'POST',
                                    headers: {
                                        'X-CSRF-TOKEN': token,
                                        'Accept': 'application/json',
                                    },
                                });
                                if (res.ok) {
                                    badge?.remove();
                                    pill?.remove();
                                    clearBtn.remove();
                                }
                            } finally {
                                clearBtn.disabled = false;
                            }
                        });
                    }
                    document.addEventListener('click', (e) => {
                        if (!wrap.contains(e.target)) closePopup();
                    });
                    document.addEventListener('keydown', (e) => {
                        if (e.key === 'Escape') closePopup();
                    });
                })();
            </script>
        @endif
        @if (($portal ?? null) === 'Admin' && ! empty($adminPhotoUrl))
            <img src="{{ $adminPhotoUrl }}" alt="" class="hidden h-10 w-10 shrink-0 rounded-full object-cover sm:block">
        @else
            <span @class([
                'h-10 w-10 shrink-0 place-items-center rounded-full bg-navy text-sm font-semibold text-white',
                'hidden sm:grid' => $isDarkShell,
                'grid' => ! $isDarkShell,
            ]) aria-hidden="true">
                {{ strtoupper(substr($userName ?? 'U', 0, 1)) }}
            </span>
        @endif
        @auth
            <form method="POST" action="{{ route(match ($portal ?? null) { 'Admin' => 'logout', 'SEO Team' => 'seo.logout', default => 'auth.logout' }) }}">
                @csrf
                <button @class(['rounded-xl text-sm whitespace-nowrap', 'inline-flex min-h-10 shrink-0 items-center px-2.5 font-semibold text-white/80 hover:bg-white/10 hover:text-white sm:px-3' => $isDarkShell, 'btn text-navy hover:bg-canvas' => ! $isDarkShell]) type="submit">Sign out</button>
            </form>
        @elseif (! request()->routeIs('auth.login', 'auth.register'))
            <a class="btn rounded-xl text-sm text-navy hover:bg-canvas" href="{{ route('auth.login') }}">Sign in</a>
        @endauth
    </div>
    @endunless
</header>
