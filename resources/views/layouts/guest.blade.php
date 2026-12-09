<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="description" content="Masuk atau daftar ke Agrismart untuk mengelola petak lahan QR Code, jadwal budidaya otomatis, dan pencatatan keuangan tani.">
        <meta property="og:type" content="website">
        <meta property="og:title" content="{{ config('app.name', 'Agrismart') }} — Masuk / Daftar">
        <meta property="og:description" content="Masuk atau daftar ke Agrismart untuk mengelola petak lahan QR Code, jadwal budidaya otomatis, dan pencatatan keuangan tani.">
        <meta property="og:image" content="{{ asset('favicon.ico') }}">
        <link rel="icon" href="{{ asset('favicon.ico') }}">

        <title>{{ config('app.name', 'Agrismart') }} &mdash; Masuk / Daftar</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased bg-gradient-to-br from-emerald-50 via-slate-50 to-teal-100 min-h-screen flex items-center justify-center p-4">
        <main class="w-full max-w-md">
            <!-- App Branding Header -->
            <div class="text-center mb-6">
                <a href="/" class="inline-flex items-center gap-2.5">
                    <span aria-hidden="true" class="text-3xl">🌾</span>
                    <span class="text-2xl font-black tracking-tight text-emerald-900">Agrismart</span>
                </a>
                <p class="text-xs text-emerald-700 mt-1 font-medium">Sistem Manajemen Lahan & Budidaya Presisi</p>
            </div>

            <!-- Card Content -->
            <div class="bg-white rounded-3xl shadow-xl shadow-emerald-950/5 border border-emerald-100 p-8">
                {{ $slot }}
            </div>
        </main>
    </body>
</html>
