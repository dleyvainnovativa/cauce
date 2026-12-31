@extends('layouts.monitor')

@section('content')
<div class="screen">
    <header>
        <div class="heading">
            <span class="mark">36</span>
            <div class="brand">Notaría 36<small>NOTARÍA PÚBLICA 36</small></div>
            <span class="separator"></span>
            <div>
                <h1>Monitor operativo</h1>
                <p style="color:var(--muted);margin-top:.3vw">Notaría · Control de plazos</p>
            </div>
        </div>
        <div class="date">
            <div class="monitor-controls">
                <button type="button" data-theme-toggle title="Cambiar tema" aria-label="Cambiar tema"><i class="fa-solid fa-circle-half-stroke"></i></button>
                <button type="button" data-fullscreen title="Pantalla completa" aria-label="Pantalla completa"><i class="fa-solid fa-expand"></i></button>
            </div>
            <span class="live">Monitoreo activo</span>
            <div>
                {{-- Clock is driven client-side; server renders initial value --}}
                <div class="clock" data-clock>{{ now()->format('H:i') }}</div>
                <p data-date>{{ $fechaCorta }}</p>
            </div>
        </div>
    </header>

    <div class="stale-banner" role="alert">⚠ Información desactualizada — reintentando conexión…</div>

    <section class="stats" aria-label="Resumen de expedientes">
        @foreach ($stats as $s)
            <div class="stat" style="--accent:{{ $s['color'] }}">
                <span class="number" data-stat="{{ $s['key'] }}">{{ $s['value'] }}</span>
                <div><div class="stat-label">{{ $s['label'] }}</div><small>{{ $s['note'] }}</small></div>
            </div>
        @endforeach
    </section>

    <main class="board" data-board>
        {{-- Vencidos --}}
        <section class="group red">
            <div class="group-header">
                <div>
                    <div class="group-title"><span class="signal"></span><h2>Vencidos</h2></div>
                    <p>Requieren atención inmediata</p>
                </div>
                <div class="group-count" data-count="vencidos">{{ count($vencidos) }} expedientes</div>
            </div>
            @foreach ($vencidos as $x)
                <article class="item">
                    <div>
                        <div class="folio">{{ $x['folio'] }}</div>
                        <h3>{{ $x['paso'] }}</h3>
                        <div class="department">{{ $x['departamento'] }}</div>
                    </div>
                    <div class="deadline"><strong>{{ $x['plazo'] }}</strong><small>Tiempo excedido</small></div>
                </article>
            @endforeach
            <div class="group-note"><span>Ordenados por tiempo excedido</span><b>{{ count($vencidos) }} de {{ $vencidosTotal }}</b></div>
        </section>

        {{-- Próximos a vencer --}}
        <section class="group yellow">
            <div class="group-header">
                <div>
                    <div class="group-title"><span class="signal"></span><h2>Próximos a vencer</h2></div>
                    <p>Actúa antes de que venza el plazo</p>
                </div>
                <div class="group-count" data-count="porvencer">{{ $porVencerTotal }} expedientes</div>
            </div>
            @foreach ($porVencer as $x)
                <article class="item">
                    <div>
                        <div class="folio">{{ $x['folio'] }}</div>
                        <h3>{{ $x['paso'] }}</h3>
                        <div class="department">{{ $x['departamento'] }}</div>
                    </div>
                    <div class="deadline"><strong>{{ $x['plazo'] }}</strong><small>Tiempo restante</small></div>
                </article>
            @endforeach
            <div class="group-note"><span>Los próximos vencimientos primero</span><b>1–{{ count($porVencer) }} de {{ $porVencerTotal }}</b></div>
        </section>
    </main>

    <footer>
        <div class="foot-left">
            <span class="foot-mark">cauce.</span><span>·</span>
            <span>Vista de solo lectura</span>
        </div>
        <div class="foot-right">
            <span class="dot"></span>Última actualización: <span data-sync>{{ now()->format('H:i:s') }}</span>
        </div>
    </footer>
</div>
@endsection
