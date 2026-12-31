@extends('layouts.app')

@section('title', 'Nuevo expediente')
@section('crumb', 'Expedientes')

@section('content')
    <div class="intro">
        <div>
            <div class="eyebrow">Operación</div>
            <h1>Nuevo expediente</h1>
            <p>Al registrar, se generan los pasos del flujo y se activa el primero.</p>
        </div>
        <div class="action"><a class="btn-cauce" href="{{ route('expedientes.index') }}">← Volver</a></div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert" style="margin-bottom:16px">{{ $errors->first() }}</div>
    @endif

    <section class="panel" style="max-width:720px">
        <form method="post" action="{{ route('expedientes.store') }}" style="padding:20px;display:grid;gap:14px">
            @csrf
            <label>Título
                <input name="title" class="form-control" required maxlength="200" value="{{ old('title') }}">
            </label>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                <label>Tipo de documento
                    <input name="document_type" class="form-control" value="{{ old('document_type') }}" placeholder="Escritura pública">
                </label>
                <label>Referencia de cliente <span style="color:#8a968d;font-size:11px">opcional</span>
                    <input name="client_reference" class="form-control" value="{{ old('client_reference') }}">
                </label>
            </div>
            <label>Descripción
                <textarea name="description" class="form-control" rows="3">{{ old('description') }}</textarea>
            </label>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                <label>Flujo de trabajo
                    <select name="workflow_template_id" class="form-select" required>
                        <option value="">— Selecciona —</option>
                        @foreach ($templates as $t)
                            <option value="{{ $t->id }}">{{ $t->name }} (v{{ $t->currentVersion->version_number }})</option>
                        @endforeach
                    </select>
                </label>
                <label>Prioridad
                    <select name="priority" class="form-select">
                        @foreach ($priorities as $p)
                            <option value="{{ $p->value }}" @selected($p->value === 'normal')>{{ $p->label() }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            @if ($templates->isEmpty())
                <p style="color:#b83938;font-size:13px">No hay plantillas publicadas. Publica un flujo en «Flujos de trabajo» primero.</p>
            @endif
            <button class="btn-cauce primary" type="submit" @disabled($templates->isEmpty())>Registrar expediente</button>
        </form>
    </section>
@endsection
