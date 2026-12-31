<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Cauce · Monitor operativo</title>
    @vite(['resources/scss/monitor.scss', 'resources/js/monitor.js'])
</head>
{{-- data-theme: "light" (mockup default) or "dark" (spec §5.11). ?tema=oscuro overrides. --}}
<body class="monitor" data-theme="{{ request('tema') === 'oscuro' ? 'dark' : ($tema ?? 'light') }}"
      data-endpoint="{{ url('/monitor/datos') }}" data-interval="{{ $pollInterval ?? 45 }}"
      data-page-size="{{ $pageSize ?? 4 }}" data-rotate="{{ $rotateSeconds ?? 10 }}">
    @yield('content')
</body>
</html>
