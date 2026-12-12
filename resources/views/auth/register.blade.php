@extends('layouts.customer')

@section('title', 'Create Form')

@section('content')
    <div class="relative mx-auto flex w-full max-w-[980px] items-center py-4 sm:py-8 lg:py-12">
        <div class="pointer-events-none absolute -top-12 -left-16 -z-10 h-72 w-72 rounded-full bg-[#FF4917]/18 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -right-16 -bottom-16 -z-10 h-80 w-80 rounded-full bg-[#0EA5E9]/18 blur-3xl" aria-hidden="true"></div>
        <div class="grid w-full overflow-hidden rounded-[28px] border border-white/65 bg-white/35 shadow-[0_28px_64px_-24px_rgba(14,26,36,0.38),inset_0_1px_0_rgba(255,255,255,0.75)] backdrop-blur-2xl lg:grid-cols-[minmax(0,1.04fr)_minmax(0,0.96fr)]">
            <section class="flex flex-col justify-center bg-white/70 p-6 backdrop-blur-xl sm:p-9 lg:border-r lg:border-white/45 lg:p-11" aria-label="Create customer account">
                <div class="mx-auto w-full max-w-md">
                    <div class="mb-6">
                        <img src="{{ asset('images/brand/linksbee-logo.png') }}?v=2" alt="LinksBee" width="893" height="251" class="mb-3 h-9 w-auto object-contain">
                        <p class="text-xs font-semibold tracking-[0.14em] text-[#D63A10] uppercase">Customer access</p>
                        <h1 class="mt-2 font-display text-3xl font-bold tracking-tight text-[#0F1E2A]">{{ $verification ? 'Enter your verification code' : 'Create form' }}</h1>
                    </div>
                    @if (session('status'))
                        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">{{ $errors->first() }}</div>
                    @endif
                    @if ($verification)
                        <p class="text-sm leading-6 text-[#4D6275]">We sent a 6-digit code to <strong class="text-[#0F1E2A]">{{ $verification['email'] }}</strong>. Open that inbox, including spam. The code is sent only to that address.</p>
                        <form method="POST" action="{{ route('auth.register.verify') }}" class="mt-4 space-y-4">
                            @csrf
                            <div>
                                <label class="text-sm font-semibold text-[#10202D]" for="code">Verification code</label>
                                <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" minlength="6" maxlength="6" required placeholder="Enter the 6-digit code" class="mt-1.5 min-h-12 w-full rounded-xl border border-white/80 bg-white/70 px-4 py-3 text-sm tracking-[0.3em] ring-1 ring-[#A8BCD0]/55 backdrop-blur-sm placeholder:tracking-normal placeholder:text-slate-400 focus:border-[#FF4917] focus:bg-white/95 focus:outline-none focus:ring-4 focus:ring-[#FF4917]/10">
                            </div>
                            <button class="btn-primary min-h-12 w-full" type="submit">Verify and create account</button>
                        </form>
                        <form method="POST" action="{{ route('auth.register.resend') }}" class="mt-3">
                            @csrf
                            <button class="inline-flex min-h-11 cursor-pointer items-center text-sm font-extrabold text-brand underline decoration-2 underline-offset-4 hover:text-brand-dark" type="submit">Send the code again</button>
                        </form>
                        <form method="POST" action="{{ route('auth.register.cancel') }}" class="mt-3">
                            @csrf
                            <button class="inline-flex min-h-11 cursor-pointer items-center text-sm font-extrabold text-brand underline decoration-2 underline-offset-4 hover:text-brand-dark" type="submit">Use a different email</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('auth.register.store') }}" class="space-y-4">
                            @csrf
                            <div>
                                <label class="text-sm font-semibold text-[#10202D]" for="name">Full name</label>
                                <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" required placeholder="Enter your name" class="mt-1.5 min-h-12 w-full rounded-xl border border-white/80 bg-white/70 px-4 py-3 text-sm text-[#10202D] ring-1 ring-[#A8BCD0]/55 backdrop-blur-sm placeholder:text-slate-400 focus:border-[#FF4917] focus:bg-white/95 focus:outline-none focus:ring-4 focus:ring-[#FF4917]/10">
                            </div>
                            <div>
                                <label class="text-sm font-semibold text-[#10202D]" for="email">Email</label>
                                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required placeholder="Enter your email" class="mt-1.5 min-h-12 w-full rounded-xl border border-white/80 bg-white/70 px-4 py-3 text-sm text-[#10202D] ring-1 ring-[#A8BCD0]/55 backdrop-blur-sm placeholder:text-slate-400 focus:border-[#FF4917] focus:bg-white/95 focus:outline-none focus:ring-4 focus:ring-[#FF4917]/10">
                            </div>
                            <div>
                                <label class="text-sm font-semibold text-[#10202D]" for="password">Password</label>
                                <div class="relative mt-1.5">
                                    <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" aria-describedby="password-requirements" required placeholder="Enter your password" class="min-h-12 w-full rounded-xl border border-white/80 bg-white/70 px-4 py-3 pr-16 text-sm text-[#10202D] ring-1 ring-[#A8BCD0]/55 backdrop-blur-sm placeholder:text-slate-400 focus:border-[#FF4917] focus:bg-white/95 focus:outline-none focus:ring-4 focus:ring-[#FF4917]/10">
                                    <button class="absolute top-1/2 right-3 -translate-y-1/2 text-xs font-semibold text-[#4D6275] hover:text-[#10202D]" type="button" aria-pressed="false" onclick="const input=document.getElementById('password'); const shown=input.type==='text'; input.type=shown?'password':'text'; this.textContent=shown?'Show':'Hide'; this.setAttribute('aria-pressed', shown?'false':'true');">Show</button>
                                </div>
                                <p id="password-requirements" class="mt-1.5 text-xs leading-5 text-[#4D6275]">Use at least 12 characters, including uppercase and lowercase letters, a number, and a symbol.</p>
                            </div>
                            <div>
                                <label class="text-sm font-semibold text-[#10202D]" for="password_confirmation">Confirm password</label>
                                <div class="relative mt-1.5">
                                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required placeholder="Confirm your password" class="min-h-12 w-full rounded-xl border border-white/80 bg-white/70 px-4 py-3 pr-16 text-sm text-[#10202D] ring-1 ring-[#A8BCD0]/55 backdrop-blur-sm placeholder:text-slate-400 focus:border-[#FF4917] focus:bg-white/95 focus:outline-none focus:ring-4 focus:ring-[#FF4917]/10">
                                    <button class="absolute top-1/2 right-3 -translate-y-1/2 text-xs font-semibold text-[#4D6275] hover:text-[#10202D]" type="button" aria-pressed="false" onclick="const input=document.getElementById('password_confirmation'); const shown=input.type==='text'; input.type=shown?'password':'text'; this.textContent=shown?'Show':'Hide'; this.setAttribute('aria-pressed', shown?'false':'true');">Show</button>
                                </div>
                            </div>
                            <button class="btn-primary mt-1 min-h-12 w-full" type="submit">Send verification code</button>
                        </form>

                        <div class="my-5 flex items-center gap-3.5 text-[11px] font-semibold tracking-[0.14em] text-[#64788A] uppercase"><span class="h-px flex-1 bg-[#C7D4E0]"></span><span>or</span><span class="h-px flex-1 bg-[#C7D4E0]"></span></div>

                        <button id="google-sign-in" type="button" class="inline-flex min-h-12 w-full cursor-pointer items-center justify-center gap-3 rounded-xl border border-white/80 bg-white/80 px-4 py-3 text-sm font-semibold text-[#10202D] ring-1 ring-[#B8C8D8]/65 shadow-[0_4px_14px_-4px_rgba(16,32,45,0.12)] backdrop-blur-md transition hover:-translate-y-0.5 hover:bg-white/95 hover:ring-[#8FA8BF] hover:shadow-[0_10px_22px_-10px_rgba(16,32,45,0.28)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FF4917]">
                            <svg viewBox="0 0 48 48" class="size-5 shrink-0" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5Z" transform="translate(0 4)"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.71 7.18l7.62 5.91c4.45-4.1 7.13-10.14 7.13-17.56Z"/><path fill="#FBBC05" d="M10.53 28.59a14.4 14.4 0 0 1 0-9.18l-7.98-6.19a23.98 23.98 0 0 0 0 21.56l7.98-6.19Z" transform="translate(0 1)"/><path fill="#34A853" d="M24 48c6.47 0 11.91-2.13 15.88-5.79l-7.62-5.91c-2.12 1.42-4.83 2.27-8.26 2.27-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48Z"/></svg>
                            Continue with Google
                        </button>
                        <p id="google-sign-in-error" class="mt-3 rounded-xl border border-[#FF4917]/25 bg-[#FFF1EC] p-3 text-sm font-semibold text-[#B9300C]" role="alert" hidden></p>
                    @endif
                    <p class="mt-6 text-center text-sm text-[#4D6275]">Already registered? <a class="font-semibold text-[#D63A10] hover:underline" href="{{ route('auth.login') }}">Sign in</a></p>
                </div>
            </section>

            <aside class="relative hidden flex-col justify-between overflow-hidden bg-[linear-gradient(160deg,#090E14_0%,#0C131B_55%,#0A1017_100%)] p-8 text-white backdrop-blur-xl lg:flex lg:p-10" aria-hidden="true">
                <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(65%_50%_at_75%_18%,rgba(255,73,23,0.18),transparent_62%),radial-gradient(50%_50%_at_18%_90%,rgba(45,212,191,0.1),transparent_60%)]"></div>
                <div class="relative z-10 flex items-center">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/[0.07] px-3.5 py-1.5 text-xs font-semibold tracking-wide text-white/85 backdrop-blur-md">
                        <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                        Verified Publisher Network
                    </span>
                </div>
                <div class="relative z-10 my-4 flex items-center justify-center">
                    <div class="relative w-full max-w-[360px]">
                        <div class="auth-float relative overflow-hidden rounded-3xl border border-white/12 bg-[#090E14]/60 shadow-[0_24px_56px_-18px_rgba(0,0,0,0.75)] ring-1 ring-[#FF4917]/15">
                            <img src="{{ asset('images/auth/linksbee-login-graphic.jpg') }}?v=2" alt="" class="block aspect-square w-full object-cover">
                            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_50%_50%,transparent_58%,rgba(9,14,20,0.55)_100%)]"></div>
                        </div>
                        <div class="auth-float-delayed absolute -bottom-3 left-3 rounded-2xl border border-white/20 bg-[#0D1620]/80 px-3.5 py-2 shadow-[0_14px_28px_rgba(0,0,0,0.45)] backdrop-blur-md">
                            <p class="text-[10px] font-semibold tracking-[0.14em] text-[#FFB199] uppercase">Live Placements</p>
                            <p class="mt-0.5 font-display text-sm font-bold text-white">Real-time link tracking</p>
                        </div>
                    </div>
                </div>
                <div class="relative z-10 mt-2 space-y-2">
                    <p class="text-[11px] font-semibold tracking-[0.16em] text-[#FF8B66] uppercase">Your next placement</p>
                    <h2 class="font-display text-2xl font-bold leading-snug text-white">Authority links, tracked from order to live URL.</h2>
                    <p class="text-sm leading-6 text-[#9FB3C6]">Monitor placements, review published backlinks, and manage invoices in one calm workspace.</p>
                </div>
            </aside>
        </div>
    </div>
@endsection

@push('scripts')
    <script type="module">
        const button = document.getElementById('google-sign-in');
        const error = document.getElementById('google-sign-in-error');
        if (button && error) {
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
        }
    </script>
@endpush
