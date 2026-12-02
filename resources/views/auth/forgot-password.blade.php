@extends('layouts.customer')

@section('title', 'Forgot Password')

@section('content')
    <div class="mx-auto max-w-xl space-y-6">
        <div>
            <p class="eyebrow text-brand">Customer access</p>
            @if (($reset['stage'] ?? null) === 'password')
                <h1 class="mt-2 text-3xl font-semibold">Choose a new password</h1>
                <p class="mt-2 text-sm text-navy/65">Use at least 12 characters with uppercase and lowercase letters, a number, and a symbol.</p>
            @elseif (($reset['stage'] ?? null) === 'code')
                <h1 class="mt-2 text-3xl font-semibold">Enter your reset code</h1>
                <p class="mt-2 text-sm leading-6 text-navy/65">If an account matches <strong class="text-navy">{{ $reset['email'] }}</strong>, we sent a 6-digit code. Open that inbox, including spam. The code expires in 10 minutes.</p>
            @else
                <h1 class="mt-2 text-3xl font-semibold">Reset your password</h1>
                <p class="mt-2 text-sm text-navy/65">Enter your account email. If it matches an account, we will send a 6-digit code to that inbox.</p>
            @endif
        </div>
        @if (session('status'))
            <p class="rounded-xl bg-green-50 p-4 text-sm text-green-800" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <p class="rounded-xl bg-red-50 p-4 text-sm text-red-800" role="alert">{{ $errors->first() }}</p>
        @endif
        <section class="panel space-y-5 p-6">
            @if (($reset['stage'] ?? null) === 'password')
                <form method="POST" action="{{ route('password.save') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="text-sm font-medium" for="password">New password</label>
                        <div class="relative mt-1">
                            <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required class="w-full rounded-lg border border-navy/15 px-3 py-2.5 pr-16 text-sm">
                            <button class="absolute top-1/2 right-3 -translate-y-1/2 cursor-pointer text-xs font-semibold text-navy/60" type="button" aria-pressed="false" onclick="const input=document.getElementById('password'); const shown=input.type==='text'; input.type=shown?'password':'text'; this.textContent=shown?'Show':'Hide'; this.setAttribute('aria-pressed', shown?'false':'true');">Show</button>
                        </div>
                    </div>
                    <div>
                        <label class="text-sm font-medium" for="password_confirmation">Confirm new password</label>
                        <div class="relative mt-1">
                            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required class="w-full rounded-lg border border-navy/15 px-3 py-2.5 pr-16 text-sm">
                            <button class="absolute top-1/2 right-3 -translate-y-1/2 cursor-pointer text-xs font-semibold text-navy/60" type="button" aria-pressed="false" onclick="const input=document.getElementById('password_confirmation'); const shown=input.type==='text'; input.type=shown?'password':'text'; this.textContent=shown?'Show':'Hide'; this.setAttribute('aria-pressed', shown?'false':'true');">Show</button>
                        </div>
                    </div>
                    <button class="btn-primary w-full" type="submit">Save new password</button>
                </form>
            @elseif (($reset['stage'] ?? null) === 'code')
                <form method="POST" action="{{ route('password.verify') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="text-sm font-medium" for="code">Reset code</label>
                        <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" minlength="6" maxlength="6" required class="mt-1 w-full rounded-lg border border-navy/15 px-3 py-2.5 text-sm tracking-[0.3em]">
                    </div>
                    <button class="btn-primary w-full" type="submit">Confirm code</button>
                </form>
                <form method="POST" action="{{ route('password.resend') }}" class="mt-3">
                    @csrf
                    <button class="inline-flex min-h-11 cursor-pointer items-center text-sm font-extrabold text-brand underline decoration-2 underline-offset-4 hover:text-brand-dark" type="submit">Send the code again</button>
                </form>
                <form method="POST" action="{{ route('password.cancel') }}" class="mt-1">
                    @csrf
                    <button class="inline-flex min-h-11 cursor-pointer items-center text-sm font-extrabold text-brand underline decoration-2 underline-offset-4 hover:text-brand-dark" type="submit">Use a different email</button>
                </form>
            @else
                <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="text-sm font-medium" for="email">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus class="mt-1 w-full rounded-lg border border-navy/15 px-3 py-2.5 text-sm">
                    </div>
                    <button class="btn-primary w-full" type="submit">Email me a reset code</button>
                </form>
            @endif
        </section>
        <p class="text-center text-sm text-navy/65"><a class="font-semibold text-brand-dark hover:underline" href="{{ route('auth.login') }}">Back to sign in</a></p>
    </div>
@endsection
