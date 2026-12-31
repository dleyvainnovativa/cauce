@extends('layouts.app')

@section('title', 'Flujos de trabajo')
@section('crumb', 'Flujos de trabajo')

@section('content')
    <div class="intro">
        <div>
            <div class="eyebrow">Configuración</div>
            <h1>Flujos de trabajo</h1>
            <p>Plantillas reutilizables con pasos, plazos y responsables.</p>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="status" style="margin-bottom:16px">{{ session('status') }}</div>
    @endif

    <div class="columns" style="grid-template-columns:minmax(0,2fr) minmax(280px,1fr)">
        <section class="panel">
            <div class="panel-heading"><div><h2>Plantillas</h2><p>{{ $templates->count() }} en total</p></div></div>
            <div class="table-wrap">
                <table class="cauce">
                    <thead><tr><th>Plantilla</th><th>Versión publicada</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($templates as $t)
                        <tr>
                            <td><span class="folio">{{ $t->name }}</span><span class="sub">{{ $t->description }}</span></td>
                            <td>{{ $t->currentVersion ? 'v'.$t->currentVersion->version_number : '—' }}</td>
                            <td>
                                @if ($t->active)
                                    <span class="traffic-pill is-green"><span class="dot"></span><span>Activa</span></span>
                                @else
                                    <span class="traffic-pill is-gray"><span class="dot"></span><span>Inactiva</span></span>
                                @endif
                            </td>
                            <td style="text-align:right;white-space:nowrap">
                                <a class="link" href="{{ route('flujos.builder', $t) }}">Editar →</a>
                                <form method="post" action="{{ route('flujos.duplicate', $t) }}" style="display:inline">@csrf
                                    <button class="link" style="background:none;border:0;cursor:pointer">Duplicar</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="color:#758179">Aún no hay plantillas. Crea la primera →</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel">
            <div class="panel-heading"><div><h2>Nueva plantilla</h2><p>Comienza un flujo</p></div></div>
            <form method="post" action="{{ route('flujos.store') }}" style="padding:0 20px 20px;display:grid;gap:12px">
                @csrf
                <label>Nombre
                    <input name="name" class="form-control" required maxlength="160" placeholder="Ej. Escritura pública">
                </label>
                <label>Descripción
                    <textarea name="description" class="form-control" rows="2"></textarea>
                </label>
                <label>Duración estimada (minutos)
                    <input name="estimated_duration_minutes" type="number" min="0" class="form-control">
                </label>
                <button class="btn-cauce primary" type="submit">Crear plantilla</button>
            </form>
        </section>
    </div>
@endsection
