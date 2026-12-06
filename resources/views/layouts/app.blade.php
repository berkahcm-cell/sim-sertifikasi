<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="SIM-SERTI KOMSINDO - Sistem Informasi Manajemen Sertifikasi Kompetensi LSP Komsindo.">
    <meta name="theme-color" content="#1e3a8a">
    <title>@yield('title', 'Dashboard') &middot; {{ config('app.name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/adminlte.js'])
    @stack('head')
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
    <div class="app-wrapper">
        <x-navbar />
        <x-sidebar />

        <main class="app-main" id="main">
            @yield('page-header')

            <x-content-wrapper>
                @yield('content')
            </x-content-wrapper>
        </main>

        <x-footer />
    </div>

    @stack('scripts')
</body>
</html>
