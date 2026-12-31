@php
    $user = auth()->user();
    $isMonitor = $user?->isMonitor() ?? false;
    // Items appear only where the user has access. Admin passes every
    // can() check via Gate::before, so admins see everything.
    $can = fn (string $perm) => $user?->can($perm) ?? false;

    $sections = [
        'OPERACIÓN' => [
            ['label' => 'Inicio',            'ico' => 'fa-solid fa-house',           'url' => url('/'),            'active' => request()->is('/'),            'count' => null,                   'show' => ! $isMonitor],
            ['label' => 'Mis pendientes',    'ico' => 'fa-solid fa-list-check',      'url' => url('/pendientes'),  'active' => request()->is('pendientes*'),  'count' => $pendientesCount ?? null, 'show' => ! $isMonitor],
            ['label' => 'Expedientes',       'ico' => 'fa-solid fa-folder-open',     'url' => url('/expedientes'), 'active' => request()->is('expedientes*'), 'count' => null,                   'show' => ! $isMonitor],
            ['label' => 'Flujos de trabajo', 'ico' => 'fa-solid fa-diagram-project', 'url' => url('/flujos'),      'active' => request()->is('flujos*'),       'count' => null,                   'show' => $can('configurar-flujos')],
            ['label' => 'Monitor operativo', 'ico' => 'fa-solid fa-desktop',         'url' => url('/monitor'),     'active' => request()->is('monitor*'),      'count' => null,                   'show' => $can('ver-monitor')],
        ],
        'ADMINISTRACIÓN' => [
            ['label' => 'Departamentos',       'ico' => 'fa-solid fa-building',      'url' => url('/departamentos'), 'active' => request()->is('departamentos*'), 'count' => null, 'show' => $can('gestionar-departamentos')],
            ['label' => 'Usuarios y permisos', 'ico' => 'fa-solid fa-users',        'url' => url('/usuarios'),       'active' => request()->is('usuarios*'),      'count' => null, 'show' => $can('gestionar-usuarios')],
            ['label' => 'Reportes',            'ico' => 'fa-solid fa-chart-column', 'url' => url('/reportes'),       'active' => request()->is('reportes*'),      'count' => null, 'show' => $can('ver-reportes')],
            ['label' => 'Configuración',       'ico' => 'fa-solid fa-gear',         'url' => url('/configuracion'), 'active' => request()->is('configuracion*'), 'count' => null, 'show' => $can('gestionar-configuracion')],
        ],
    ];
    $userName = $user?->name ?? 'Notaría 36';
    $userRole = $user?->role?->label() ?? 'Administrador';
    $initials = collect(explode(' ', $userName))->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('');
@endphp

<aside class="sidebar" id="mobile-sidebar" aria-label="Menú principal">
    <button class="drawer-close" id="drawer-close" type="button" aria-label="Cerrar menú">&times;</button>

    <div class="brand">
        <div class="cauce-mark">36</div>
        <div>
            <div class="cauce-wordmark brand-name">Notaría 36</div>
            <div class="brand-caption">Notaría Pública 36</div>
        </div>
    </div>

    @foreach ($sections as $title => $items)
        @php $visible = array_filter($items, fn ($i) => $i['show']); @endphp
        @if (count($visible))
            <div class="nav-section">{{ $title }}</div>
            @foreach ($visible as $item)
                <a class="nav {{ $item['active'] ? 'active' : '' }}" href="{{ $item['url'] }}"
                   @if($item['active']) aria-current="page" @endif>
                    <i class="ico {{ $item['ico'] }}" aria-hidden="true"></i>
                    {{ $item['label'] }}
                    @if (!is_null($item['count']))
                        <span class="count">{{ $item['count'] }}</span>
                    @endif
                </a>
            @endforeach
        @endif
    @endforeach

    <button id="install-app" type="button" class="nav" style="display:none;margin-top:auto;border:1px solid #39302f;background:transparent;color:#d9d3d5;cursor:pointer;font-size:13px">
        <i class="ico fa-solid fa-download" aria-hidden="true"></i> Instalar app
    </button>

    <div class="account">
        <div class="avatar">{{ strtoupper($initials) }}</div>
        <div>
            <strong>{{ $userName }}</strong>
            <small>{{ $userRole }}</small>
        </div>
        @auth
            <form method="post" action="{{ route('logout') }}" style="margin-left:auto">
                @csrf
                <button type="submit" title="Cerrar sesión" aria-label="Cerrar sesión"
                        style="background:none;border:0;color:#a79ea1;cursor:pointer;font-size:16px;line-height:1">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </button>
            </form>
        @endauth
    </div>
</aside>
