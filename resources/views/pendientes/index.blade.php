@extends('layouts.app')

@section('title', 'Mis pendientes')
@section('crumb', 'Mis pendientes')

@section('content')
    <div class="intro">
        <div>
            <div class="eyebrow">Operación</div>
            <h1>Mis pendientes</h1>
            <p>{{ $actor->name }} · {{ $pendientes->count() }} tarea(s) asignada(s), por urgencia.</p>
        </div>
    </div>

    <section class="panel">
        <div class="table-wrap">
            <table class="cauce">
                <thead><tr><th>Tarea</th><th>Expediente</th><th>Área</th><th>Plazo</th><th>Estado</th></tr></thead>
                <tbody>
                @forelse ($pendientes as $r)
                    @php $step = $r['step']; $st = $r['status']; @endphp
                    <tr onclick="window.location='{{ route('expedientes.show', $step->document) }}'" style="cursor:pointer">
                        <td><span class="folio" style="color:#293b34">{{ $step->name }}</span>
                            <span class="sub">{{ $step->status->label() }}@if($step->is_paused) · en pausa @endif</span></td>
                        <td>{{ $step->document->folio }}<span class="sub">{{ $step->document->document_type }}</span></td>
                        <td>{{ $step->department?->name ?? '—' }}</td>
                        <td class="time {{ $st->status->timeClass() }}">{{ $st->humanRemaining() }}</td>
                        <td><x-traffic-pill :status="$st->status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="color:#758179">No tienes tareas asignadas. 🎉</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
