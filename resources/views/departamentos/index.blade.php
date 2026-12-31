@extends('layouts.app')
@section('title', 'Departamentos')
@section('crumb', 'Departamentos')
@section('content')
    <div class="intro">
        <div><div class="eyebrow">Administración</div><h1>Departamentos</h1>
        <p>Áreas de la notaría y su supervisor responsable.</p></div>
    </div>
    <section class="panel">
        <div class="table-wrap"><table class="cauce">
            <thead><tr><th>Departamento</th><th>Supervisor</th><th>Empleados</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse ($departments as $d)
                <tr>
                    <td><span class="folio" style="color:#293b34">{{ $d->name }}</span><span class="sub">{{ $d->description }}</span></td>
                    <td>{{ $d->supervisor?->name ?? '—' }}</td>
                    <td>{{ $d->members_count }}</td>
                    <td>@if($d->active)<span class="traffic-pill is-green"><span class="dot"></span><span>Activo</span></span>
                        @else<span class="traffic-pill is-gray"><span class="dot"></span><span>Inactivo</span></span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="4" style="color:#758179">Sin departamentos.</td></tr>
            @endforelse
            </tbody></table></div>
    </section>
@endsection
