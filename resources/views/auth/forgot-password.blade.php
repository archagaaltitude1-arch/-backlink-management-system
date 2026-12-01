@extends('layouts.customer')

@section('title', 'Forgot Password')

@section('content')
    <div class="mx-auto max-w-xl space-y-6">
        <div>
            <p class="eyebrow text-brand">Customer access</p>
            <h1 class="mt-2 text-3xl font-semibold">Reset your password</h1>
            <p class="mt-2 text-sm text-navy/65">Enter your account email and we’ll send a password reset link if an account matches.</p>
        </div>
        @if (session('status'))
            <p class="rounded-xl bg-green-50 p-4 text-sm text-green-800" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <p class="rounded-xl bg-red-50 p-4 text-sm text-red-800" role="alert">{{ $errors->first() }}</p>
        @endif
        <section class="panel space-y-5 p-6">
            <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="text-sm font-medium" for="email">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus class="mt-1 w-full rounded-lg border border-navy/15 px-3 py-2.5 text-sm">
                </div>
                <button class="btn-primary w-full" type="submit">Email me a reset link</button>
            </form>
        </section>
        <p class="text-center text-sm text-navy/65"><a class="font-semibold text-brand-dark hover:underline" href="{{ route('auth.login') }}">Back to sign in</a></p>
    </div>
@endsection
