{{-- Admin shell. Pages use @extends('layouts.admin') with @section('title') and @section('content'). --}}
@php
    $account = auth()->user();
    $portal = 'Admin';
    $userName = $account?->name ?? 'Admin User';
    $userRole = $account?->role?->role_name ?? 'Admin';
    $adminUnreadNotifications = 0;
    $adminPhotoUrl = null;
    if ($account) {
        $workspace = app(\App\Http\Controllers\Admin\AdminWorkspace::class);
        $workspace->rememberSync($account);
        $adminUnreadNotifications = $account->unreadNotifications()->where('type', 'admin.insight')->count();
        $adminPhotoUrl = $workspace->photoPath($account) ? route('admin.profile-photo') : null;
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', 'Admin') · LinksBee</title>
        @fonts
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=manrope:400,500,600,700,800&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @include('components.site-branding-head', ['applyTheme' => false])
        @stack('head')
    </head>
    <body class="admin-workspace portal-staff font-sans text-[#1A2330] antialiased">
        <div class="flex min-h-screen">
            <div id="sidebar-backdrop" class="fixed inset-x-0 top-16 bottom-0 z-30 hidden bg-navy/50 lg:hidden"></div>
            @include('components.admin-sidebar')
            <div class="flex min-w-0 flex-1 flex-col">
                @include('components.navbar')
                <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                    @yield('content')
                </main>
                @include('components.footer')
            </div>
        </div>
        @stack('scripts')
    </body>
</html>
