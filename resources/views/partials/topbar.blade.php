@php
    // es-MX long date. Relies on carbon locale set in a service provider,
    // but we format explicitly here so it works even before that is wired.
    $dias  = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
    $meses = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
    $now   = now();
    $fechaLarga = sprintf('%s, %d de %s de %d', $dias[$now->dayOfWeek], $now->day, $meses[$now->month - 1], $now->year);
@endphp

<header class="topbar">
    <div class="mobile-brand">
        <button class="menu-toggle" id="menu-toggle" type="button" aria-label="Abrir menú"
                aria-controls="mobile-sidebar" aria-expanded="false">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
        </button>
        <div class="mobile-logo">
            <img src="{{ asset('logo.png') }}" alt="Notaría Pública 36">
        </div>
    </div>

    <div class="crumb">Notaría 36 <strong>/ &nbsp; @yield('crumb', 'Inicio')</strong></div>

    <div class="top-right">
        <span class="date">{{ $fechaLarga }}</span>
        <a href="{{ url('/pendientes') }}" class="bell" aria-label="Notificaciones" title="Notificaciones"><i class="fa-regular fa-bell"></i></a>
        <strong>{{ strtoupper(mb_substr(auth()->user()?->name ?? 'N3', 0, 2)) }}</strong>
    </div>
</header>
