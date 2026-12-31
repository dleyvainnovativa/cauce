@extends('layouts.app')

@section('title', $document->folio)
@section('crumb', 'Expedientes')

@section('content')
    @php use App\Enums\StepInstanceStatus; $current = $document->currentStep; @endphp

    <div class="intro">
        <div>
            <div class="eyebrow">{{ $document->folio }} · {{ $document->template->name }} v{{ $document->version->version_number }}</div>
            <h1>{{ $document->title }}</h1>
            <p>{{ $document->status->label() }} · Prioridad {{ $document->priority->label() }}
               @if ($document->estimated_completion_at) · Estimado: {{ $document->estimated_completion_at->format('d/m/Y H:i') }} @endif</p>
        </div>
        <div class="action"><a class="btn-cauce" href="{{ route('expedientes.index') }}">← Volver</a></div>
    </div>

    @if (session('status'))
        <div class="alert alert-success" role="status" style="margin-bottom:16px">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert" style="margin-bottom:16px">{{ $errors->first() }}</div>
    @endif

    <div class="columns" style="grid-template-columns:minmax(0,1.7fr) minmax(300px,1fr)">
        {{-- Step timeline --}}
        <section class="panel">
            <div class="panel-heading"><div><h2>Pasos del flujo</h2><p>{{ $document->steps->count() }} paso(s)</p></div></div>
            <div style="padding:6px 18px 18px;display:flex;flex-direction:column;gap:8px">
                @foreach ($document->steps as $step)
                    @php $isCurrent = $current && $current->id === $step->id; @endphp
                    <article style="border:1px solid {{ $isCurrent ? '#254c3b' : 'var(--cauce-line)' }};border-radius:10px;padding:12px 14px;background:#fff">
                        <div style="display:flex;justify-content:space-between;gap:10px;align-items:start">
                            <div>
                                <strong style="font-size:14px">{{ $step->position }}. {{ $step->name }}</strong>
                                <div class="sub" style="font-size:11px;color:#758179;margin-top:3px">
                                    {{ $step->department?->name ?? 'Sin área' }} · {{ $step->assignee?->name ?? 'Sin asignar' }}
                                    @if ($step->due_at) · vence {{ $step->due_at->format('d/m H:i') }} @endif
                                </div>
                            </div>
                            <div style="display:flex;gap:6px;align-items:center;white-space:nowrap">
                                <span class="traffic-pill is-gray" style="background:#eef1ed"><span>{{ $step->status->label() }}</span></span>
                                @if ($step->started_at)
                                    <x-traffic-pill :status="$step->deadlineStatus()->status" />
                                @endif
                            </div>
                        </div>
                        @if ($step->checklists->isNotEmpty())
                            <ul style="margin:8px 0 0;padding-left:18px;font-size:11px;color:#6b776f">
                                @foreach ($step->checklists as $c)
                                    <li>{{ $c->completed ? '✓' : '○' }} {{ $c->label }}@if($c->required) <span style="color:#b83938">*</span>@endif</li>
                                @endforeach
                            </ul>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>

        <div style="display:flex;flex-direction:column;gap:18px">
            {{-- Actions on the current step --}}
            @if ($current)
                <section class="panel">
                    <div class="panel-heading"><div><h2>Acción · {{ $current->name }}</h2><p>{{ $current->status->label() }}</p></div></div>
                    <div style="padding:0 18px 18px;display:flex;flex-direction:column;gap:12px">
                        @if ($current->status === StepInstanceStatus::Active)
                            <form method="post" action="{{ route('expedientes.steps.submit', $current) }}" style="display:grid;gap:8px">
                                @csrf
                                @foreach ($current->checklists as $c)
                                    <label style="display:flex;gap:8px;align-items:center;font-size:12px">
                                        <input type="checkbox" name="checklist[]" value="{{ $c->id }}" @checked($c->completed)>
                                        {{ $c->label }} @if($c->required)<span style="color:#b83938">*</span>@endif
                                    </label>
                                @endforeach
                                <button class="btn-cauce primary" type="submit">
                                    {{ $current->requires_approval ? 'Enviar a aprobación' : 'Completar paso' }}
                                </button>
                            </form>
                        @elseif ($current->status === StepInstanceStatus::PendingApproval)
                            <form method="post" action="{{ route('expedientes.steps.approve', $current) }}">@csrf
                                <button class="btn-cauce primary" type="submit">Aprobar</button>
                            </form>
                            <form method="post" action="{{ route('expedientes.steps.corrections', $current) }}" style="display:grid;gap:6px">@csrf
                                <input name="justification" class="form-control" placeholder="Motivo de corrección" required>
                                <button class="btn-cauce" type="submit">Solicitar correcciones</button>
                            </form>
                        @endif

                        {{-- Pause / resume --}}
                        @if ($current->is_paused)
                            <form method="post" action="{{ route('expedientes.steps.resume', $current) }}">@csrf
                                <button class="btn-cauce" type="submit">Reanudar</button>
                            </form>
                        @else
                            <form method="post" action="{{ route('expedientes.steps.pause', $current) }}" style="display:grid;gap:6px">@csrf
                                <input name="reason" class="form-control" placeholder="Motivo de pausa (opcional)">
                                <button class="btn-cauce" type="submit">Pausar</button>
                            </form>
                        @endif

                        {{-- Reassign --}}
                        <form method="post" action="{{ route('expedientes.steps.reassign', $current) }}" style="display:grid;gap:6px">@csrf
                            <select name="user_id" class="form-select" required>
                                <option value="">Reasignar a…</option>
                                @foreach ($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
                            </select>
                            <button class="btn-cauce" type="submit">Reasignar</button>
                        </form>

                        {{-- Return to an earlier completed step --}}
                        @php $earlier = $document->steps->where('position', '<', $current->position); @endphp
                        @if ($earlier->isNotEmpty())
                            <form method="post" action="" style="display:grid;gap:6px"
                                  onsubmit="this.action='{{ url('expedientes/pasos') }}/'+this.step_id.value+'/regresar'">
                                @csrf
                                <select name="step_id" class="form-select" required>
                                    <option value="">Regresar a…</option>
                                    @foreach ($earlier as $e)<option value="{{ $e->id }}">{{ $e->position }}. {{ $e->name }}</option>@endforeach
                                </select>
                                <input name="justification" class="form-control" placeholder="Motivo" required>
                                <button class="btn-cauce" type="submit">Regresar</button>
                            </form>
                        @endif
                    </div>
                </section>
            @endif

            {{-- Attachments (private storage) --}}
            <section class="panel">
                <div class="panel-heading"><div><h2>Anexos</h2><p>Archivos de soporte (privados)</p></div></div>
                <div style="padding:0 18px 16px">
                    @forelse ($document->attachments as $a)
                        <div style="display:flex;justify-content:space-between;gap:10px;padding:8px 0;border-top:1px solid #edf0ed;font-size:12px">
                            <a class="link" href="{{ route('expedientes.attachments.download', $a) }}">{{ $a->original_name }}</a>
                            <span class="sub" style="color:#8a968d">{{ number_format(($a->size ?? 0) / 1024, 0) }} KB</span>
                        </div>
                    @empty
                        <p style="color:#758179;font-size:12px;padding:8px 0">Sin anexos.</p>
                    @endforelse

                    @if ($document->status->isOpen())
                        <form method="post" action="{{ route('expedientes.attachments.store', $document) }}" enctype="multipart/form-data" style="margin-top:10px;display:grid;gap:8px">
                            @csrf
                            @if ($current)<input type="hidden" name="document_workflow_step_id" value="{{ $current->id }}">@endif
                            <input type="file" name="file" class="form-control" required>
                            <button class="btn-cauce" type="submit">Cargar anexo</button>
                        </form>
                    @endif
                </div>
            </section>

            {{-- Activity log (audit) --}}
            <section class="panel">
                <div class="panel-heading"><div><h2>Historial</h2><p>Registro de auditoría</p></div></div>
                <div class="activity">
                    @forelse ($document->activities->take(20) as $a)
                        <div class="event">
                            <span class="event-symbol">•</span>
                            <div>
                                <strong>{{ $a->description ?? $a->action }}</strong>
                                <span class="sub">{{ $a->user?->name ?? 'Sistema' }}@if($a->justification) · {{ $a->justification }}@endif</span>
                            </div>
                            <time>{{ $a->created_at?->format('d/m H:i') }}</time>
                        </div>
                    @empty
                        <p style="color:#758179;padding:10px 0">Sin movimientos.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
@endsection
