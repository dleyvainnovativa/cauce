@extends('layouts.app')
@section('title', 'Configuración')
@section('crumb', 'Configuración')
@section('content')
    <div class="intro">
        <div><div class="eyebrow">Administración</div><h1>Configuración</h1>
        <p>Calendario laboral, días festivos y parámetros del sistema.</p></div>
    </div>
    <div class="columns" style="grid-template-columns:1fr 1fr">
        <section class="panel">
            <div class="panel-heading"><div><h2>Horario laboral</h2><p>{{ $calendar?->name ?? 'Sin calendario' }} · {{ $calendar?->timezone }}</p></div></div>
            <div class="table-wrap"><table class="cauce">
                <thead><tr><th>Día</th><th>Horario</th></tr></thead>
                <tbody>
                @forelse (($calendar?->workingHours ?? collect())->groupBy('weekday') as $weekday => $periods)
                    <tr><td>{{ $dias[$weekday] ?? $weekday }}</td>
                        <td>{{ $periods->map(fn($p) => substr($p->open_time,0,5).'–'.substr($p->close_time,0,5))->join(' · ') }}</td></tr>
                @empty
                    <tr><td colspan="2" style="color:#758179">Sin horarios configurados.</td></tr>
                @endforelse
                </tbody></table></div>
            <div class="footer-line">Umbral de alerta: {{ $warningPct }}% · Tema del monitor: {{ $monitorTheme }}</div>
        </section>
        <section class="panel">
            <div class="panel-heading"><div><h2>Días festivos</h2><p>{{ $holidays->count() }} este año y adelante</p></div></div>
            <div class="table-wrap"><table class="cauce">
                <thead><tr><th>Fecha</th><th>Descripción</th></tr></thead>
                <tbody>
                @forelse ($holidays as $h)
                    <tr><td>{{ $h->date->format('d/m/Y') }}</td><td>{{ $h->name }}</td></tr>
                @empty
                    <tr><td colspan="2" style="color:#758179">Sin días festivos.</td></tr>
                @endforelse
                </tbody></table></div>
        </section>
    </div>
    <div class="bottom"><span>Edición de estos parámetros disponible próximamente.</span></div>
@endsection
