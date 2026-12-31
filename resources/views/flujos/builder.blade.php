@extends('layouts.app')

@section('title', 'Constructor de flujo')
@section('crumb', 'Flujos de trabajo')

@push('vite')
    @vite('resources/js/builder.js')
@endpush

@section('content')
    <div class="intro">
        <div>
            <div class="eyebrow">Constructor · Borrador v{{ $version->version_number }}</div>
            <h1>{{ $template->name }}</h1>
            <p>Arrastra para reordenar los pasos. Los cambios crean una versión nueva; los expedientes en curso no se modifican.</p>
        </div>
        <div class="action" style="display:flex;gap:9px">
            <a class="btn-cauce" href="{{ route('flujos.index') }}">← Volver</a>
            <form method="post" action="{{ route('flujos.publish', $version) }}"
                  onsubmit="return confirm('¿Publicar la versión v{{ $version->version_number }}? Se asignará a los expedientes nuevos.')">
                @csrf
                <button class="btn-cauce primary" type="submit">Publicar versión</button>
            </form>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="status" style="margin-bottom:16px">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert" style="margin-bottom:16px">{{ $errors->first() }}</div>
    @endif

    <div class="columns" style="grid-template-columns:minmax(0,1.9fr) minmax(300px,1fr)">
        {{-- Ordered steps --}}
        <section class="panel">
            <div class="panel-heading"><div><h2>Pasos del flujo</h2><p>{{ $version->steps->count() }} paso(s), en orden</p></div></div>
            <div id="step-list" data-reorder-url="{{ route('flujos.steps.reorder', $version) }}"
                 data-csrf="{{ csrf_token() }}" style="padding:8px 18px 18px;display:flex;flex-direction:column;gap:10px">
                @forelse ($version->steps as $step)
                    <article class="step-card" data-step-id="{{ $step->id }}" x-data="{ edit: false }"
                             style="border:1px solid var(--cauce-line);border-radius:10px;padding:12px 14px;background:#fff">
                        <div style="display:grid;grid-template-columns:auto 1fr auto;gap:12px;align-items:start">
                            <span class="drag-handle" title="Arrastrar" style="cursor:grab;color:#9aa8a0;font-size:16px;padding-top:2px"><i class="fa-solid fa-grip-vertical"></i></span>
                            <div>
                                <strong style="font-size:14px">{{ $step->position }}. {{ $step->name }}</strong>
                                <div class="sub" style="font-size:11px;color:#758179;margin-top:3px">
                                    {{ $step->department?->name ?? 'Sin área' }} ·
                                    {{ $step->max_execution_time }} {{ $step->time_unit->label() }} ·
                                    {{ $step->deadline_mode->label() }}
                                    @if ($step->requires_approval) · requiere aprobación @endif
                                    @if ($step->requires_attachment) · requiere anexo @endif
                                </div>
                                @if ($step->checklists->isNotEmpty())
                                    <div class="sub" style="font-size:11px;color:#8a968d;margin-top:4px">
                                        Checklist: {{ $step->checklists->pluck('label')->join(', ') }}
                                    </div>
                                @endif
                            </div>
                            <div style="display:flex;gap:12px;white-space:nowrap;align-items:center">
                                <button type="button" class="link" @click="edit = !edit" style="background:none;border:0;cursor:pointer" x-text="edit ? 'Cerrar' : 'Editar'">Editar</button>
                                <form method="post" action="{{ route('flujos.steps.destroy', $step) }}"
                                      onsubmit="return confirm('¿Eliminar este paso?')">
                                    @csrf @method('DELETE')
                                    <button class="link" style="background:none;border:0;cursor:pointer;color:#b83938">Eliminar</button>
                                </form>
                            </div>
                        </div>

                        {{-- Inline edit form (individual step editing) --}}
                        <div x-show="edit" x-cloak style="margin-top:12px;border-top:1px solid var(--cauce-line);padding-top:12px">
                            <form method="post" action="{{ route('flujos.steps.update', $step) }}" style="display:grid;gap:10px">
                                @csrf
                                <label>Nombre del paso
                                    <input name="name" class="form-control" required maxlength="160" value="{{ $step->name }}">
                                </label>
                                <label>Área responsable
                                    <select name="department_id" class="form-select">
                                        <option value="">— Sin asignar —</option>
                                        @foreach ($departments as $d)
                                            <option value="{{ $d->id }}" @selected($step->department_id === $d->id)>{{ $d->name }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px">
                                    <label>Tiempo máx.
                                        <input name="max_execution_time" type="number" min="1" value="{{ $step->max_execution_time }}" class="form-control" required>
                                    </label>
                                    <label>Unidad
                                        <select name="time_unit" class="form-select">
                                            @foreach ($units as $u)<option value="{{ $u->value }}" @selected($step->time_unit === $u)>{{ $u->label() }}</option>@endforeach
                                        </select>
                                    </label>
                                    <label>Plazo
                                        <select name="deadline_mode" class="form-select">
                                            @foreach ($modes as $m)<option value="{{ $m->value }}" @selected($step->deadline_mode === $m)>{{ $m->label() }}</option>@endforeach
                                        </select>
                                    </label>
                                </div>
                                <label>Umbral de alerta (%) <span style="color:#8a968d;font-size:11px">— opcional</span>
                                    <input name="warning_threshold_pct" type="number" min="1" max="100" class="form-control" value="{{ $step->warning_threshold_pct }}" placeholder="75">
                                </label>
                                <label style="display:flex;align-items:center;gap:8px;font-size:13px">
                                    <input type="checkbox" name="requires_approval" value="1" @checked($step->requires_approval)> Requiere aprobación
                                </label>
                                <label style="display:flex;align-items:center;gap:8px;font-size:13px">
                                    <input type="checkbox" name="requires_attachment" value="1" @checked($step->requires_attachment)> Requiere anexo
                                </label>
                                <label>Checklist <span style="color:#8a968d;font-size:11px">— un ítem por línea</span>
                                    <textarea name="checklist" class="form-control" rows="3">{{ $step->checklists->pluck('label')->join("\n") }}</textarea>
                                </label>
                                <button class="btn-cauce primary" type="submit">Guardar cambios</button>
                            </form>
                        </div>
                    </article>
                @empty
                    <p style="color:#758179;padding:10px 0">Aún no hay pasos. Agrega el primero →</p>
                @endforelse
            </div>
        </section>

        {{-- Add step --}}
        <section class="panel">
            <div class="panel-heading"><div><h2>Agregar paso</h2></div></div>
            <form method="post" action="{{ route('flujos.steps.store', $version) }}" style="padding:0 20px 20px;display:grid;gap:11px">
                @csrf
                <label>Nombre del paso
                    <input name="name" class="form-control" required maxlength="160" placeholder="Ej. Revisión jurídica">
                </label>
                <label>Área responsable
                    <select name="department_id" class="form-select">
                        <option value="">— Sin asignar —</option>
                        @foreach ($departments as $d)
                            <option value="{{ $d->id }}">{{ $d->name }}</option>
                        @endforeach
                    </select>
                </label>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                    <label>Tiempo máx.
                        <input name="max_execution_time" type="number" min="1" value="1" class="form-control" required>
                    </label>
                    <label>Unidad
                        <select name="time_unit" class="form-select">
                            @foreach ($units as $u)
                                <option value="{{ $u->value }}" @selected($u->value === 'hours')>{{ $u->label() }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <label>Cálculo del plazo
                    <select name="deadline_mode" class="form-select">
                        @foreach ($modes as $m)
                            <option value="{{ $m->value }}">{{ $m->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Umbral de alerta (%) <span style="color:#8a968d;font-size:11px">— opcional, anula el global</span>
                    <input name="warning_threshold_pct" type="number" min="1" max="100" class="form-control" placeholder="75">
                </label>
                <label style="display:flex;align-items:center;gap:8px;font-size:13px">
                    <input type="checkbox" name="requires_approval" value="1"> Requiere aprobación
                </label>
                <label style="display:flex;align-items:center;gap:8px;font-size:13px">
                    <input type="checkbox" name="requires_attachment" value="1"> Requiere anexo
                </label>
                <label>Checklist <span style="color:#8a968d;font-size:11px">— un ítem por línea</span>
                    <textarea name="checklist" class="form-control" rows="3" placeholder="Verificar identificaciones&#10;Cotejar anexos"></textarea>
                </label>
                <button class="btn-cauce primary" type="submit">Agregar paso</button>
            </form>
        </section>
    </div>
@endsection
