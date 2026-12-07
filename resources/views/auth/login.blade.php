@extends('layouts.customer')

@section('title', 'Sign In')

@section('content')
    <div class="mx-auto flex w-full max-w-[560px] items-center py-3 sm:py-8 lg:py-12">
        <section class="w-full rounded-[1.75rem] bg-white p-6 shadow-sm ring-1 ring-[#152029]/10 sm:p-9 lg:p-10" aria-label="Customer sign in">
                <div class="mx-auto w-full max-w-md">
                    <div class="mb-7">
                        <p class="text-xs font-semibold tracking-[0.14em] text-[#D63A10] uppercase">Customer access</p>
                        <h2 class="mt-2 font-display text-3xl font-bold tracking-tight text-[#152029]">Welcome back</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Sign in to pick up where you left off.</p>
                    </div>

                    @if (session('status'))
                        <p class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
                    @endif
                    @if ($errors->any())
                        <p class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">{{ $errors->first() }}</p>
                    @endif

                    <button id="google-sign-in" type="button" class="inline-flex min-h-12 w-full items-center justify-center gap-3 rounded-xl bg-white px-4 py-3 text-sm font-semibold text-[#152029] ring-1 ring-[#152029]/15 transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917]">
                        <svg viewBox="0 0 48 48" class="size-5" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5Z" transform="translate(0 4)"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.71 7.18l7.62 5.91c4.45-4.1 7.13-10.14 7.13-17.56Z"/><path fill="#FBBC05" d="M10.53 28.59a14.4 14.4 0 0 1 0-9.18l-7.98-6.19a23.98 23.98 0 0 0 0 21.56l7.98-6.19Z" transform="translate(0 1)"/><path fill="#34A853" d="M24 48c6.47 0 11.91-2.13 15.88-5.79l-7.62-5.91c-2.12 1.42-4.83 2.27-8.26 2.27-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48Z"/></svg>
                        Continue with Google
                    </button>
                    <p id="google-sign-in-error" class="mt-3 rounded-xl bg-rose-50 p-3 text-sm text-rose-800" role="alert" hidden></p>

                    <div class="my-6 flex items-center gap-4 text-xs font-medium text-slate-400"><span class="h-px flex-1 bg-[#152029]/10"></span><span>OR SIGN IN WITH EMAIL</span><span class="h-px flex-1 bg-[#152029]/10"></span></div>

                    <form method="POST" action="{{ route('auth.authenticate') }}" class="space-y-5">
                        @csrf
                        <div>
                            <label class="text-sm font-semibold text-[#152029]" for="email">Email address</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required placeholder="Enter your email" class="mt-2 min-h-12 w-full rounded-xl border border-[#152029]/15 bg-white px-4 py-3 text-sm text-[#152029] outline-none transition placeholder:text-slate-400 focus:border-[#FF4917] focus:ring-4 focus:ring-[#FF4917]/10">
                        </div>
                        <div>
                            <div class="flex items-center justify-between gap-3">
                                <label class="text-sm font-semibold text-[#152029]" for="password">Password</label>
                                <a class="text-sm font-semibold text-[#D63A10] hover:underline focus-visible:rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917]" href="{{ route('password.request') }}">Forgot password?</a>
                            </div>
                            <div class="relative mt-2">
                                <input id="password" name="password" type="password" autocomplete="current-password" required placeholder="Enter your password" class="min-h-12 w-full rounded-xl border border-[#152029]/15 bg-white px-4 py-3 pr-16 text-sm text-[#152029] outline-none transition placeholder:text-slate-400 focus:border-[#FF4917] focus:ring-4 focus:ring-[#FF4917]/10">
                                <button class="absolute top-1/2 right-3 -translate-y-1/2 text-xs font-semibold text-slate-600" type="button" aria-pressed="false" onclick="const input=document.getElementById('password'); const shown=input.type==='text'; input.type=shown?'password':'text'; this.textContent=shown?'Show':'Hide'; this.setAttribute('aria-pressed', shown?'false':'true');">Show</button>
                            </div>
                        </div>
                        <label class="flex min-h-6 items-center gap-2.5 text-sm text-slate-600">
                            <input type="checkbox" name="remember" value="1" class="size-4 rounded border-[#152029]/25 text-[#FF4917] focus:ring-[#FF4917]">
                            Remember me
                        </label>
                        <button class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-[#FF4917] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#e33f13] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#152029]" type="submit">Sign in <span aria-hidden="true">→</span></button>
                    </form>

                    <p class="mt-7 text-center text-sm text-slate-600">New to the workspace? <a class="font-semibold text-[#D63A10] hover:underline focus-visible:rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917]" href="{{ route('auth.register') }}">Create an account</a></p>
                </div>
        </section>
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
