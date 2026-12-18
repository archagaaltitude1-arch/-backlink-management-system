@extends('layouts.customer')

@section('title', 'Choose a New Password')

@section('content')
    <div class="mx-auto max-w-xl space-y-6">
        <div>
            <p class="eyebrow text-brand">Customer access</p>
            <h1 class="mt-2 text-3xl font-semibold">Choose a new password</h1>
            <p class="mt-2 text-sm text-navy/65">Use at least 12 characters with uppercase and lowercase letters, a number, and a symbol.</p>
        </div>
        @if ($errors->any())
            <p class="rounded-xl bg-red-50 p-4 text-sm text-red-800" role="alert">{{ $errors->first() }}</p>
        @endif
        <section class="panel space-y-5 p-6">
            <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div>
                    <label class="text-sm font-medium" for="email">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email" required class="mt-1 w-full rounded-lg border border-navy/15 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label class="text-sm font-medium" for="password">New password</label>
                    <div class="relative mt-1">
                        <input id="password" name="password" type="password" autocomplete="new-password" required class="w-full rounded-lg border border-navy/15 px-3 py-2.5 pr-16 text-sm">
                        <button class="absolute top-1/2 right-3 -translate-y-1/2 cursor-pointer text-xs font-semibold text-navy/60" type="button" aria-pressed="false" onclick="const input=document.getElementById('password'); const shown=input.type==='text'; input.type=shown?'password':'text'; this.textContent=shown?'Show':'Hide'; this.setAttribute('aria-pressed', shown?'false':'true');">Show</button>
                    </div>
                </div>
                <div>
                    <label class="text-sm font-medium" for="password_confirmation">Confirm new password</label>
                    <div class="relative mt-1">
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required class="w-full rounded-lg border border-navy/15 px-3 py-2.5 pr-16 text-sm">
                        <button class="absolute top-1/2 right-3 -translate-y-1/2 cursor-pointer text-xs font-semibold text-navy/60" type="button" aria-pressed="false" onclick="const input=document.getElementById('password_confirmation'); const shown=input.type==='text'; input.type=shown?'password':'text'; this.textContent=shown?'Show':'Hide'; this.setAttribute('aria-pressed', shown?'false':'true');">Show</button>
                    </div>
                </div>
                <button class="btn-primary w-full" type="submit">Save new password</button>
            </form>
        </section>
    </div>
@endsection
