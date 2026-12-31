@extends('layouts.app')

@section('title', 'Reportes')
@section('crumb', 'Reportes')

@push('vite')
    @vite('resources/js/reports.js')
@endpush

@php
    use App\Services\WorkflowReportService as R;
@endphp

@section('content')
    <div class="intro">
        <div>
            <div class="eyebrow">Análisis</div>
            <h1>Reportes</h1>
            <p>Desempeño, cuellos de botella y cargas de trabajo.</p>
        </div>
    </div>

    {{-- Filters --}}
    <section class="panel" style="margin-bottom:18px">
        <form method="get" action="{{ route('reportes.index') }}" style="padding:16px 20px;display:grid;grid-template-columns:repeat(6,1fr);gap:12px;align-items:end">
            <label>Desde<input type="date" name="from" class="form-control" value="{{ $filters['from'] ?? '' }}"></label>
            <label>Hasta<input type="date" name="to" class="form-control" value="{{ $filters['to'] ?? '' }}"></label>
            <label>Área
                <select name="department_id" class="form-select">
                    <option value="">Todas</option>
                    @foreach ($departments as $d)<option value="{{ $d->id }}" @selected(($filters['department_id'] ?? null) == $d->id)>{{ $d->name }}</option>@endforeach
                </select>
            </label>
            <label>Empleado
                <select name="employee_id" class="form-select">
                    <option value="">Todos</option>
                    @foreach ($employees as $u)<option value="{{ $u->id }}" @selected(($filters['employee_id'] ?? null) == $u->id)>{{ $u->name }}</option>@endforeach
                </select>
            </label>
            <label>Plantilla
                <select name="template_id" class="form-select">
                    <option value="">Todas</option>
                    @foreach ($templates as $t)<option value="{{ $t->id }}" @selected(($filters['template_id'] ?? null) == $t->id)>{{ $t->name }}</option>@endforeach
                </select>
            </label>
            <div style="display:flex;gap:8px">
                <button class="btn-cauce primary" type="submit">Filtrar</button>
                <a class="btn-cauce" href="{{ route('reportes.index') }}">Limpiar</a>
            </div>
        </form>
    </section>

    {{-- KPI tiles --}}
    <div class="stats">
        <div class="stat" style="--accent:#334a40"><div class="stat-head">Expedientes concluidos <span class="status-dot"></span></div><div class="stat-number">{{ $summary['completedDocs'] }}</div><small>en el periodo</small></div>
        <div class="stat" style="--accent:#207457"><div class="stat-head">Cumplimiento en tiempo <span class="status-dot"></span></div><div class="stat-number">{{ $summary['onTimePct'] !== null ? $summary['onTimePct'].'%' : '—' }}</div><small>pasos dentro del plazo</small></div>
        <div class="stat" style="--accent:#a66c14"><div class="stat-head">Tiempo prom. de conclusión <span class="status-dot"></span></div><div class="stat-number" style="font-size:26px">{{ R::humanDuration($summary['avgCompletionSeconds']) }}</div><small>hábil, por expediente</small></div>
        <div class="stat" style="--accent:#b83938"><div class="stat-head">Retraso promedio <span class="status-dot"></span></div><div class="stat-number" style="font-size:26px">{{ R::humanDuration($summary['avgDelaySeconds']) }}</div><small>en pasos vencidos</small></div>
    </div>

    {{-- Charts --}}
    <div class="columns" style="grid-template-columns:1fr 1fr;margin-top:18px">
        <section class="panel"><div class="panel-heading"><div><h2>Real vs. esperado por paso</h2><p>Horas hábiles promedio</p></div></div>
            <div style="padding:16px"><canvas id="chart-steps" height="200"></canvas></div></section>
        <section class="panel"><div class="panel-heading"><div><h2>Conclusiones por semana</h2><p>Expedientes concluidos</p></div></div>
            <div style="padding:16px"><canvas id="chart-trend" height="200"></canvas></div></section>
    </div>

    <div class="columns" style="grid-template-columns:1fr 1fr;margin-top:18px">
        <section class="panel"><div class="panel-heading"><div><h2>Vencidos por área</h2></div></div>
            <div style="padding:16px"><canvas id="chart-overdue-dept" height="180"></canvas></div></section>

        {{-- Most delayed steps --}}
        <section class="panel">
            <div class="panel-heading"><div><h2>Pasos más retrasados</h2><p>Mayor exceso promedio</p></div>
                <a class="link" href="{{ route('reportes.export', ['report' => 'pasos', ...$filters]) }}">Exportar CSV →</a></div>
            <div class="table-wrap"><table class="cauce">
                <thead><tr><th>Paso</th><th>Veces</th><th>Real</th><th>Esperado</th><th>Exceso</th></tr></thead>
                <tbody>
                @forelse ($mostDelayed as $r)
                    <tr><td>{{ $r['name'] }}</td><td>{{ $r['count'] }}</td>
                        <td>{{ R::humanDuration($r['avgActual']) }}</td>
                        <td>{{ R::humanDuration($r['avgExpected']) }}</td>
                        <td class="time {{ $r['avgOverrun'] > 0 ? 'red' : 'green' }}">{{ ($r['avgOverrun'] > 0 ? '+' : '') . R::humanDuration(abs($r['avgOverrun'])) }}</td></tr>
                @empty
                    <tr><td colspan="5" style="color:#758179">Sin datos en el periodo.</td></tr>
                @endforelse
                </tbody></table></div>
        </section>
    </div>

    {{-- Tables row --}}
    <div class="lower" style="margin-top:18px">
        <section class="panel">
            <div class="panel-heading"><div><h2>Vencidos por empleado</h2></div>
                <a class="link" href="{{ route('reportes.export', ['report' => 'empleados', ...$filters]) }}">Exportar CSV →</a></div>
            <div class="table-wrap"><table class="cauce">
                <thead><tr><th>Empleado</th><th>Vencidos</th></tr></thead>
                <tbody>@forelse ($overdueByEmployee as $r)<tr><td>{{ $r['name'] }}</td><td>{{ $r['count'] }}</td></tr>
                @empty<tr><td colspan="2" style="color:#758179">Sin vencidos.</td></tr>@endforelse</tbody></table></div>
        </section>

        <section class="panel">
            <div class="panel-heading"><div><h2>Motivos de retraso</h2><p>Pausas registradas</p></div>
                <a class="link" href="{{ route('reportes.export', ['report' => 'motivos', ...$filters]) }}">Exportar CSV →</a></div>
            <div class="table-wrap"><table class="cauce">
                <thead><tr><th>Motivo</th><th>Veces</th></tr></thead>
                <tbody>@forelse ($delayReasons as $r)<tr><td>{{ $r['reason'] }}</td><td>{{ $r['count'] }}</td></tr>
                @empty<tr><td colspan="2" style="color:#758179">Sin motivos registrados.</td></tr>@endforelse</tbody></table></div>
        </section>
    </div>

    {{-- Chart data for reports.js (assembled in the controller) --}}
    <script type="application/json" id="report-charts">
        {!! json_encode($chartData, JSON_UNESCAPED_UNICODE) !!}
    </script>
@endsection
