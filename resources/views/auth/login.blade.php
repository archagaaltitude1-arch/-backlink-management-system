@extends('layouts.customer')

@section('title', 'Sign In')

@section('content')
    <div class="relative mx-auto flex w-full max-w-[980px] items-center py-4 sm:py-8 lg:py-12">
        <div class="pointer-events-none absolute -top-12 -left-16 -z-10 h-72 w-72 rounded-full bg-[#FF4917]/18 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -right-16 -bottom-16 -z-10 h-80 w-80 rounded-full bg-[#0EA5E9]/18 blur-3xl" aria-hidden="true"></div>
        <div class="grid w-full overflow-hidden rounded-[28px] border border-white/65 bg-white/35 shadow-[0_28px_64px_-24px_rgba(14,26,36,0.38),inset_0_1px_0_rgba(255,255,255,0.75)] backdrop-blur-2xl lg:grid-cols-[minmax(0,1.04fr)_minmax(0,0.96fr)]">
            <section class="flex flex-col justify-center bg-white/70 p-6 backdrop-blur-xl sm:p-9 lg:border-r lg:border-white/45 lg:p-11" aria-label="Customer sign in">
                <div class="mx-auto w-full max-w-md">
                    <div class="mb-7">
                        <p class="text-xs font-semibold tracking-[0.14em] text-[#D63A10] uppercase">Customer access</p>
                        <h1 class="mt-2 font-display text-3xl font-bold tracking-tight text-[#0F1E2A]">Welcome back</h1>
                        <p class="mt-2 text-sm leading-6 text-[#4D6275]">Sign in to track your placements, orders, and backlinks.</p>
                    </div>

                    @if (session('status'))
                        <p class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
                    @endif
                    @if ($errors->any())
                        <p class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">{{ $errors->first() }}</p>
                    @endif

                    <form method="POST" action="{{ route('auth.authenticate') }}" class="space-y-5">
                        @csrf
                        <div>
                            <label class="text-sm font-semibold text-[#10202D]" for="email">Email address</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required placeholder="Enter your email" class="mt-2 min-h-12 w-full rounded-xl border border-white/80 bg-white/70 px-4 py-3 text-sm text-[#10202D] ring-1 ring-[#A8BCD0]/55 backdrop-blur-sm outline-none transition placeholder:text-slate-400 focus:border-[#FF4917] focus:bg-white/95 focus:ring-4 focus:ring-[#FF4917]/10">
                        </div>
                        <div>
                            <div class="flex items-center justify-between gap-3">
                                <label class="text-sm font-semibold text-[#10202D]" for="password">Password</label>
                                <a class="text-sm font-semibold text-[#D63A10] hover:underline focus-visible:rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917]" href="{{ route('password.request') }}">Forgot password?</a>
                            </div>
                            <div class="relative mt-2">
                                <input id="password" name="password" type="password" autocomplete="current-password" required placeholder="Enter your password" class="min-h-12 w-full rounded-xl border border-white/80 bg-white/70 px-4 py-3 pr-16 text-sm text-[#10202D] ring-1 ring-[#A8BCD0]/55 backdrop-blur-sm outline-none transition placeholder:text-slate-400 focus:border-[#FF4917] focus:bg-white/95 focus:ring-4 focus:ring-[#FF4917]/10">
                                <button class="absolute top-1/2 right-3 -translate-y-1/2 text-xs font-semibold text-[#4D6275] hover:text-[#10202D]" type="button" aria-pressed="false" onclick="const input=document.getElementById('password'); const shown=input.type==='text'; input.type=shown?'password':'text'; this.textContent=shown?'Show':'Hide'; this.setAttribute('aria-pressed', shown?'false':'true');">Show</button>
                            </div>
                        </div>
                        <label class="flex min-h-6 items-center gap-2.5 text-sm text-[#4D6275]">
                            <input type="checkbox" name="remember" value="1" class="size-4 rounded border-[#B8C8D8] text-[#FF4917] focus:ring-[#FF4917]">
                            Remember me
                        </label>
                        <button class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-[#FF4917] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#e33f13] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#152029]" type="submit">Sign in <span aria-hidden="true">→</span></button>
                    </form>

                    <div class="my-5 flex items-center gap-3.5 text-[11px] font-semibold tracking-[0.14em] text-[#64788A] uppercase"><span class="h-px flex-1 bg-[#C7D4E0]"></span><span>or</span><span class="h-px flex-1 bg-[#C7D4E0]"></span></div>

                    <button id="google-sign-in" type="button" class="inline-flex min-h-12 w-full cursor-pointer items-center justify-center gap-3 rounded-xl border border-white/80 bg-white/80 px-4 py-3 text-sm font-semibold text-[#10202D] ring-1 ring-[#B8C8D8]/65 shadow-[0_4px_14px_-4px_rgba(16,32,45,0.12)] backdrop-blur-md transition hover:-translate-y-0.5 hover:bg-white/95 hover:ring-[#8FA8BF] hover:shadow-[0_10px_22px_-10px_rgba(16,32,45,0.28)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917]">
                        <svg viewBox="0 0 48 48" class="size-5 shrink-0" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5Z" transform="translate(0 4)"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.71 7.18l7.62 5.91c4.45-4.1 7.13-10.14 7.13-17.56Z"/><path fill="#FBBC05" d="M10.53 28.59a14.4 14.4 0 0 1 0-9.18l-7.98-6.19a23.98 23.98 0 0 0 0 21.56l7.98-6.19Z" transform="translate(0 1)"/><path fill="#34A853" d="M24 48c6.47 0 11.91-2.13 15.88-5.79l-7.62-5.91c-2.12 1.42-4.83 2.27-8.26 2.27-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48Z"/></svg>
                        Continue with Google
                    </button>
                    <p id="google-sign-in-error" class="mt-3 rounded-xl border border-[#FF4917]/25 bg-[#FFF1EC] p-3 text-sm font-semibold text-[#B9300C]" role="alert" hidden></p>

                    <p class="mt-7 text-center text-sm text-[#4D6275]">New to the workspace? <a class="font-semibold text-[#D63A10] hover:underline focus-visible:rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917]" href="{{ route('auth.register') }}">Create an account</a></p>
                </div>
            </section>

            <aside class="relative hidden flex-col justify-between overflow-hidden bg-[linear-gradient(155deg,rgba(13,27,38,0.9)_0%,rgba(20,40,56,0.86)_52%,rgba(29,45,56,0.9)_100%)] p-9 text-white backdrop-blur-xl lg:flex lg:p-11" aria-hidden="true">
                <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(60%_50%_at_85%_12%,rgba(255,73,23,0.24),transparent_62%),radial-gradient(50%_55%_at_12%_90%,rgba(45,212,191,0.16),transparent_60%)]"></div>
                <div class="pointer-events-none absolute inset-0 opacity-20 [background-image:linear-gradient(rgba(255,255,255,0.08)_1px,transparent_1px),linear-gradient(90deg,rgba(255,255,255,0.08)_1px,transparent_1px)] [background-size:36px_36px]"></div>
                <div class="relative z-10 flex items-center justify-between">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/[0.07] px-3.5 py-1.5 text-xs font-semibold tracking-wide text-white/85">
                        <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                        Verified Publisher Network
                    </span>
                    <span class="text-xs font-semibold tracking-[0.16em] text-white/45 uppercase">BacklinkPro</span>
                </div>
                <div class="relative z-10 my-6 flex items-center justify-center py-4">
                    <div class="relative w-full max-w-[340px]">
                        <svg viewBox="0 0 340 250" class="h-auto w-full drop-shadow-[0_18px_36px_rgba(0,0,0,0.35)]" fill="none">
                            <defs>
                                <linearGradient id="bladeLinkFlowA" x1="0" y1="0" x2="1" y2="1">
                                    <stop offset="0%" stop-color="#FF7A52"/>
                                    <stop offset="100%" stop-color="#FF4917"/>
                                </linearGradient>
                                <linearGradient id="bladeLinkFlowB" x1="0" y1="1" x2="1" y2="0">
                                    <stop offset="0%" stop-color="#2DD4BF"/>
                                    <stop offset="100%" stop-color="#38BDF8"/>
                                </linearGradient>
                            </defs>
                            <circle cx="170" cy="125" r="96" stroke="rgba(255,255,255,0.09)" stroke-width="1" stroke-dasharray="4 6"/>
                            <circle cx="170" cy="125" r="62" stroke="rgba(255,255,255,0.12)" stroke-width="1"/>
                            <path d="M52 72 C 98 76, 118 102, 170 125" stroke="url(#bladeLinkFlowA)" stroke-width="2.2" stroke-linecap="round" stroke-dasharray="6 6" class="auth-dash"/>
                            <path d="M286 64 C 242 74, 218 100, 170 125" stroke="url(#bladeLinkFlowB)" stroke-width="2.2" stroke-linecap="round" stroke-dasharray="6 6" class="auth-dash-reverse"/>
                            <path d="M62 192 C 106 176, 130 152, 170 125" stroke="url(#bladeLinkFlowB)" stroke-width="2" stroke-linecap="round" stroke-dasharray="5 6" class="auth-dash"/>
                            <path d="M280 186 C 236 172, 212 150, 170 125" stroke="url(#bladeLinkFlowA)" stroke-width="2" stroke-linecap="round" stroke-dasharray="5 6" class="auth-dash-reverse"/>
                            <circle cx="52" cy="72" r="14" fill="#172E3F" stroke="#FF7A52" stroke-width="2"/><circle cx="52" cy="72" r="4" fill="#FF4917"/>
                            <circle cx="286" cy="64" r="14" fill="#172E3F" stroke="#2DD4BF" stroke-width="2"/><circle cx="286" cy="64" r="4" fill="#2DD4BF"/>
                            <circle cx="62" cy="192" r="12" fill="#172E3F" stroke="#38BDF8" stroke-width="2"/><circle cx="62" cy="192" r="3.5" fill="#38BDF8"/>
                            <circle cx="280" cy="186" r="12" fill="#172E3F" stroke="#FF7A52" stroke-width="2"/><circle cx="280" cy="186" r="3.5" fill="#FF4917"/>
                            <circle cx="170" cy="125" r="34" fill="rgba(255,73,23,0.16)" class="auth-pulse"/>
                            <circle cx="170" cy="125" r="24" fill="#FF4917"/>
                            <path d="M161 125h18m-11-7-7 7 7 7m4-14 7 7-7 7" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <div class="auth-float absolute -top-2 right-0 rounded-2xl border border-white/22 bg-white/[0.11] px-3.5 py-2.5 shadow-[0_14px_28px_rgba(0,0,0,0.28)] backdrop-blur-md">
                            <p class="text-[10px] font-semibold tracking-[0.14em] text-[#99F6E4] uppercase">Authority</p>
                            <p class="mt-0.5 font-display text-base font-bold text-white">DR 78 · Live</p>
                        </div>
                        <div class="auth-float-delayed absolute -bottom-2 left-0 rounded-2xl border border-white/22 bg-white/[0.11] px-3.5 py-2.5 shadow-[0_14px_28px_rgba(0,0,0,0.28)] backdrop-blur-md">
                            <p class="text-[10px] font-semibold tracking-[0.14em] text-[#FFB199] uppercase">Placements</p>
                            <p class="mt-0.5 font-display text-base font-bold text-white">Real-time tracking</p>
                        </div>
                    </div>
                </div>
                <div class="relative z-10 space-y-2.5">
                    <h2 class="font-display text-2xl font-bold leading-snug text-white">Authority links, tracked from order to live URL.</h2>
                    <p class="text-sm leading-6 text-[#B7C7D6]">Monitor placements, review published backlinks, and manage invoices in one calm workspace.</p>
                </div>
            </aside>
        </div>
    </div>
@endsection

@push('scripts')
    <script type="module">
        const button = document.getElementById('google-sign-in');
        const error = document.getElementById('google-sign-in-error');
        const sdk = Promise.all([
            import('https://www.gstatic.com/firebasejs/13.4.0/firebase-app.js'),
            import('https://www.gstatic.com/firebasejs/13.4.0/firebase-auth.js'),
        ]).then(([appSdk, authSdk]) => {
            const app = appSdk.initializeApp(@js(config('services.firebase')));

            import('https://www.gstatic.com/firebasejs/13.4.0/firebase-analytics.js')
                .then(async (analyticsSdk) => {
                    if (await analyticsSdk.isSupported()) {
                        analyticsSdk.getAnalytics(app);
                    }
                })
                .catch(() => {});

            return {
                ...authSdk,
                auth: authSdk.initializeAuth(app, {
                    persistence: authSdk.inMemoryPersistence,
                    popupRedirectResolver: authSdk.browserPopupRedirectResolver,
                }),
            };
        }).catch(() => null);

        button.addEventListener('click', async () => {
            button.disabled = true;
            error.hidden = true;
            let firebase;

            try {
                firebase = await sdk;
                if (!firebase) {
                    error.textContent = 'Google sign-in could not load. Please try again.';
                    error.hidden = false;
                    return;
                }

                const result = await firebase.signInWithPopup(firebase.auth, new firebase.GoogleAuthProvider());
                const response = await fetch(@js(route('auth.google.firebase', absolute: false)), {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ id_token: await result.user.getIdToken() }),
                });
                const data = await response.json();

                if (response.ok && data.redirect) {
                    window.location.assign(data.redirect);
                    return;
                }

                error.textContent = data.errors?.google?.[0] ?? data.message ?? 'Google sign-in failed. Please try again.';
                error.hidden = false;
            } catch (failure) {
                error.textContent = {
                    'auth/operation-not-allowed': 'Google sign-in is disabled in Firebase Authentication.',
                    'auth/unauthorized-domain': 'This website domain must be authorized in Firebase Authentication.',
                    'auth/popup-blocked': 'Allow pop-ups for this website and try again.',
                    'auth/popup-closed-by-user': 'Google sign-in was cancelled. Please try again.',
                }[failure.code] ?? 'Google sign-in failed. Please try again.';
                error.hidden = false;
            } finally {
                button.disabled = false;
                if (firebase?.auth.currentUser) {
                    await firebase.signOut(firebase.auth).catch(() => {});
                }
            }
        });
    </script>
@endpush
