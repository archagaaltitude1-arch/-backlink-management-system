@extends('layouts.customer')

@section('title', 'Create Account')

@section('content')
    <div class="mx-auto max-w-xl space-y-6">
        <div>
            <p class="eyebrow text-brand">Customer access</p>
            <h1 class="mt-2 text-3xl font-semibold">{{ $verification ? 'Enter your verification code' : 'Create your account' }}</h1>
        </div>
        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }}</div>
        @endif
        <section class="panel p-6">
            @if ($verification)
                <p class="text-sm leading-6 text-navy/70">We sent a 6-digit code to <strong>{{ $verification['email'] }}</strong>. Open that inbox, including spam. The code is sent only to that address.</p>
                <form method="POST" action="{{ route('auth.register.verify') }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label class="text-sm font-medium" for="code">Verification code</label>
                        <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" minlength="6" maxlength="6" required placeholder="Enter the 6-digit code" class="mt-1 w-full rounded-lg border border-navy/15 px-3 py-2.5 text-sm tracking-[0.3em] placeholder:tracking-normal placeholder:text-[#8B939C]">
                    </div>
                    <button class="btn-primary w-full" type="submit">Verify and create account</button>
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
                        <label class="text-sm font-medium" for="name">Full name</label>
                        <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" required placeholder="Enter your name" class="mt-1 w-full rounded-lg border border-navy/15 px-3 py-2.5 text-sm placeholder:text-[#8B939C]">
                    </div>
                    <div>
                        <label class="text-sm font-medium" for="email">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required placeholder="Enter your email" class="mt-1 w-full rounded-lg border border-navy/15 px-3 py-2.5 text-sm placeholder:text-[#8B939C]">
                    </div>
                    <div>
                        <label class="text-sm font-medium" for="password">Password</label>
                        <div class="relative mt-1">
                            <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" aria-describedby="password-requirements" required placeholder="Enter your password" class="w-full rounded-lg border border-navy/15 px-3 py-2.5 pr-16 text-sm placeholder:text-[#8B939C]">
                            <button class="absolute top-1/2 right-3 -translate-y-1/2 text-xs font-semibold text-navy/60" type="button" aria-pressed="false" onclick="const input=document.getElementById('password'); const shown=input.type==='text'; input.type=shown?'password':'text'; this.textContent=shown?'Show':'Hide'; this.setAttribute('aria-pressed', shown?'false':'true');">Show</button>
                        </div>
                        <p id="password-requirements" class="mt-1 text-xs leading-5 text-navy/60">Use at least 12 characters, including uppercase and lowercase letters, a number, and a symbol.</p>
                    </div>
                    <div>
                        <label class="text-sm font-medium" for="password_confirmation">Confirm password</label>
                        <div class="relative mt-1">
                            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required placeholder="Confirm your password" class="w-full rounded-lg border border-navy/15 px-3 py-2.5 pr-16 text-sm placeholder:text-[#8B939C]">
                            <button class="absolute top-1/2 right-3 -translate-y-1/2 text-xs font-semibold text-navy/60" type="button" aria-pressed="false" onclick="const input=document.getElementById('password_confirmation'); const shown=input.type==='text'; input.type=shown?'password':'text'; this.textContent=shown?'Show':'Hide'; this.setAttribute('aria-pressed', shown?'false':'true');">Show</button>
                        </div>
                    </div>
                    <button class="btn-primary w-full" type="submit">Send verification code</button>
                </form>
            @endif
        </section>
        <p class="text-sm text-navy/65">Already registered? <a class="font-semibold text-brand hover:underline" href="{{ route('auth.login') }}">Sign in</a></p>
    </div>
@endsection
