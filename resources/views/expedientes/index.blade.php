@extends('layouts.app')

@section('title', 'Expedientes')
@section('crumb', 'Expedientes')

@section('content')
    <div class="intro">
        <div>
            <div class="eyebrow">Operación</div>
            <h1>Expedientes</h1>
            <p>Seguimiento de todos los expedientes y su paso actual.</p>
        </div>
        <div class="action">
            <a class="btn-cauce primary" href="{{ route('expedientes.create') }}">＋ &nbsp; Nuevo expediente</a>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="status" style="margin-bottom:16px">{{ session('status') }}</div>
    @endif

    <section class="panel">
        <div class="table-wrap">
            <table class="cauce">
                <thead><tr><th>Folio</th><th>Título</th><th>Paso actual</th><th>Responsable</th><th>Prioridad</th><th>Estado</th></tr></thead>
                <tbody>
                @forelse ($documents as $doc)
                    <tr onclick="window.location='{{ route('expedientes.show', $doc) }}'" style="cursor:pointer">
                        <td><span class="folio">{{ $doc->folio }}</span></td>
                        <td>{{ $doc->title }}<span class="sub">{{ $doc->document_type }}</span></td>
                        <td>{{ $doc->currentStep?->name ?? '—' }}</td>
                        <td>{{ $doc->currentAssignee?->name ?? 'Sin asignar' }}</td>
                        <td>{{ $doc->priority->label() }}</td>
                        <td>
                            @php $open = $doc->currentStep?->deadlineStatus(); @endphp
                            @if ($open)
                                <x-traffic-pill :status="$open->status" />
                            @else
                                <span class="traffic-pill is-blue"><span class="dot"></span><span>{{ $doc->status->label() }}</span></span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="color:#758179">Aún no hay expedientes. Registra el primero →</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="footer-line">{{ $documents->total() }} expediente(s). {{ $documents->links() }}</div>
    </section>
@endsection
