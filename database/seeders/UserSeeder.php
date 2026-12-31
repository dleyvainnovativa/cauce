<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds one account per role plus a few collaborators, wires them to
 * departments, and sets each department's supervisor.
 *
 * Dev password for every seeded account: "password" — change before
 * any non-local environment.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $juridica    = Department::where('slug', 'area-juridica')->first();
        $proyectistas = Department::where('slug', 'proyectistas')->first();
        $recepcion   = Department::where('slug', 'recepcion')->first();
        $direccion   = Department::where('slug', 'direccion')->first();

        // Administrador
        $this->make('María Rodríguez', 'admin@cauce.mx', UserRole::Administrador, $direccion);

        // Notario / Director
        $this->make('Lic. Jorge Mendoza', 'notario@cauce.mx', UserRole::Notario, $direccion);

        // Supervisores de área
        $supJuridica = $this->make('Ana Pérez', 'supervisor.juridica@cauce.mx', UserRole::Supervisor, $juridica);
        $supProy     = $this->make('Luis Ortega', 'supervisor.proyectistas@cauce.mx', UserRole::Supervisor, $proyectistas);

        // Colaboradores
        $this->make('Carlos Ruiz', 'colaborador1@cauce.mx', UserRole::Colaborador, $juridica);
        $this->make('Daniela Soto', 'colaborador2@cauce.mx', UserRole::Colaborador, $proyectistas);
        $this->make('Pedro Gómez', 'colaborador3@cauce.mx', UserRole::Colaborador, $recepcion);

        // Monitor (read-only TV account)
        $this->make('Pantalla Recepción', 'monitor@cauce.mx', UserRole::Monitor, null);

        // Assign responsible supervisors
        $juridica?->update(['supervisor_id' => $supJuridica->id]);
        $proyectistas?->update(['supervisor_id' => $supProy->id]);
    }

    private function make(string $name, string $email, UserRole $role, ?Department $department): User
    {
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make('password'),
                'primary_department_id' => $department?->id,
                'active' => true,
            ],
        );

        $user->syncRoles([$role->value]);

        if ($department) {
            $user->departments()->syncWithoutDetaching([$department->id]);
        }

        return $user;
    }
}
