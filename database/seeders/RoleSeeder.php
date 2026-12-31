<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Seeds the 5 roles (spec §4) and an initial permission set, then maps
 * permissions to roles. Idempotent: safe to re-run.
 */
class RoleSeeder extends Seeder
{
    /** Initial permission catalogue. */
    private const PERMISSIONS = [
        'gestionar-usuarios',
        'gestionar-departamentos',
        'configurar-flujos',
        'configurar-calendario',
        'configurar-notificaciones',
        'gestionar-configuracion',
        'ver-todos-expedientes',
        'ver-expedientes-departamento',
        'aprobar-pasos',
        'asignar-responsables',
        'ver-reportes',
        'ver-tareas-asignadas',
        'actualizar-progreso',
        'completar-pasos',
        'subir-archivos',
        'comentar',
        'ver-monitor',
    ];

    /** Role → permissions. Administrador gets everything via Gate::before,
     *  but we still grant the full set so the UI reflects it. */
    private const MAP = [
        UserRole::Administrador->value => '*',
        UserRole::Notario->value => [
            'ver-todos-expedientes', 'aprobar-pasos', 'asignar-responsables', 'ver-reportes', 'comentar',
        ],
        UserRole::Supervisor->value => [
            'ver-expedientes-departamento', 'asignar-responsables', 'aprobar-pasos', 'ver-reportes', 'comentar',
        ],
        UserRole::Colaborador->value => [
            'ver-tareas-asignadas', 'actualizar-progreso', 'completar-pasos', 'subir-archivos', 'comentar',
        ],
        UserRole::Monitor->value => [
            'ver-monitor',
        ],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (self::MAP as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($permissions === '*' ? self::PERMISSIONS : $permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
