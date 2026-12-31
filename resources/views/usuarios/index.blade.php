@extends('layouts.app')
@section('title', 'Usuarios y permisos')
@section('crumb', 'Usuarios')
@section('content')
    <div class="intro">
        <div><div class="eyebrow">Administración</div><h1>Usuarios y permisos</h1>
        <p>Cuentas del sistema y su rol.</p></div>
    </div>
    <section class="panel">
        <div class="table-wrap"><table class="cauce">
            <thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Departamento</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse ($users as $u)
                <tr>
                    <td><span class="folio" style="color:#293b34">{{ $u->name }}</span></td>
                    <td>{{ $u->email }}</td>
                    <td>{{ $u->role?->label() ?? '—' }}</td>
                    <td>{{ $u->primaryDepartment?->name ?? '—' }}</td>
                    <td>@if($u->active)<span class="traffic-pill is-green"><span class="dot"></span><span>Activo</span></span>
                        @else<span class="traffic-pill is-gray"><span class="dot"></span><span>Inactivo</span></span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="5" style="color:#758179">Sin usuarios.</td></tr>
            @endforelse
            </tbody></table></div>
    </section>
@endsection
