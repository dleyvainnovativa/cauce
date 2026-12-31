<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="vapid-key" content="{{ config('webpush.public_key') }}">
    <meta name="theme-color" content="#a82448">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <title>Notaría 36 · @yield('title', 'Gestión de expedientes')</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js', 'resources/js/push.js', 'resources/js/pwa.js'])
    @stack('vite')
</head>
<body>
<div class="layout">
    @include('partials.sidebar')
    <button class="drawer-backdrop" id="drawer-backdrop" type="button" aria-label="Cerrar menú" tabindex="-1"></button>

    <main class="main">
        @include('partials.topbar')
        <div class="content">
            @yield('content')
            <div class="bottom">
                <span>Notaría Pública 36 · Gestión de expedientes</span>
                <span>{{ config('app.env') === 'production' ? '' : 'Entorno de desarrollo' }}</span>
            </div>
        </div>
    </main>
</div>

@include('partials.toast')
</body>
</html>
