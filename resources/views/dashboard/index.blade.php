@extends('layouts.app')

@section('title', 'Inicio')
@section('crumb', 'Inicio')

@section('content')
    <div class="intro">
        <div>
            <div class="eyebrow">Control operativo</div>
            <h1>Buen día, {{ $firstName }}.</h1>
            <p>Estos son los expedientes que requieren tu atención hoy.</p>
        </div>
        <div class="action" style="display:flex;gap:9px">
            <a class="btn-cauce" href="{{ url('/monitor') }}"><i class="fa-solid fa-desktop"></i> &nbsp; Monitor</a>
            <a class="btn-cauce primary" href="{{ route('expedientes.create') }}"><i class="fa-solid fa-plus"></i> &nbsp; Nuevo expediente</a>
        </div>
    </div>

    {{-- KPI row --}}
    <div class="stats">
        @foreach ($stats as $s)
            <div class="stat" style="--accent:{{ $s['color'] }}">
                <div class="stat-head">{{ $s['label'] }} <span class="status-dot"></span></div>
                <div class="stat-number">{{ $s['value'] }}</div>
                <small>{{ $s['note'] }}</small>
            </div>
        @endforeach
    </div>

    <div class="columns">
        {{-- Priority expedientes --}}
        <section class="panel">
            <div class="panel-heading">
                <div>
                    <h2>Expedientes prioritarios</h2>
                    <p>Ordenados por urgencia y plazo de atención</p>
                </div>
                <a class="link" href="{{ route('expedientes.index') }}">Ver expedientes →</a>
            </div>
            <div class="table-wrap">
                <table class="cauce">
                    <thead>
                        <tr><th>Expediente</th><th>Proceso actual</th><th>Plazo</th><th>Estado</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($priority as $row)
                            <tr>
                                <td><span class="folio">{{ $row['folio'] }}</span><span class="sub">{{ $row['tipo'] }}</span></td>
                                <td>{{ $row['paso'] }}<span class="sub">{{ $row['departamento'] }}</span></td>
                                <td class="time {{ $row['status']->timeClass() }}">{{ $row['plazo'] }}</td>
                                <td><x-traffic-pill :status="$row['status']" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="footer-line">Mostrando los {{ count($priority) }} expedientes más urgentes de {{ $activosTotal }} activos.</div>
        </section>

        {{-- Mis pendientes --}}
        <section class="panel">
            <div class="panel-heading">
                <div>
                    <h2>Mis pendientes <span style="font-size:12px;color:#68776f;font-weight:400">({{ count($pendientes) }})</span></h2>
                    <p>Asignados a ti</p>
                </div>
                <a class="link" href="{{ route('pendientes') }}">Ver todos →</a>
            </div>
            <div class="tasks">
                @foreach ($pendientes as $t)
                    <div class="task">
                        <span class="status-dot" style="--accent:{{ $t['status']->color() }}"></span>
                        <div>
                            <h3>{{ $t['titulo'] }}</h3>
                            <p>{{ $t['folio'] }} · {{ $t['tipo'] }}</p>
                        </div>
                        <span class="task-time" style="color:{{ $t['status']->color() }}">{{ $t['plazo'] }}</span>
                    </div>
                @endforeach
                <a class="more" href="{{ route('pendientes') }}" style="display:block;text-decoration:none">Ir a mis pendientes →</a>
            </div>
        </section>
    </div>

    <div class="lower">
        {{-- Department workload --}}
        <section class="panel">
            <div class="panel-heading">
                <div><h2>Carga por departamento</h2><p>Expedientes actualmente en cada área</p></div>
                <a class="link" href="{{ route('reportes.index') }}">Ver reporte →</a>
            </div>
            <div class="department-list">
                @foreach ($workload as $d)
                    <div class="department">
                        <span>{{ $d['nombre'] }}</span>
                        <div class="track" role="img" aria-label="En tiempo {{ $d['green'] }}%, por vencer {{ $d['amber'] }}%, vencidos {{ $d['red'] }}%">
                            <i style="background:#53a67b;width:{{ $d['green'] }}%"></i>
                            <i style="background:#e8b64e;width:{{ $d['amber'] }}%"></i>
                            <i style="background:#c8564d;width:{{ $d['red'] }}%"></i>
                        </div>
                        <strong>{{ $d['total'] }}</strong>
                    </div>
                @endforeach
                <div class="legend">
                    <span><i style="background:#53a67b"></i>En tiempo</span>
                    <span><i style="background:#e8b64e"></i>Por vencer</span>
                    <span><i style="background:#c8564d"></i>Vencidos</span>
                </div>
            </div>
        </section>

        {{-- Recent activity (from the audit log) --}}
        <section class="panel">
            <div class="panel-heading">
                <div><h2>Actividad reciente</h2><p>Últimos movimientos de expedientes</p></div>
                <a class="link" href="{{ route('reportes.index') }}">Ver historial →</a>
            </div>
            <div class="activity">
                @foreach ($activity as $e)
                    <div class="event">
                        <span class="event-symbol" @if($e['tone'] === 'red') style="background:#fae9e6;color:#b83938" @endif>{{ $e['icon'] }}</span>
                        <div>
                            <strong>{{ $e['titulo'] }}</strong>
                            <span class="sub">{{ $e['detalle'] }}</span>
                        </div>
                        <time>{{ $e['cuando'] }}</time>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
@endsection
