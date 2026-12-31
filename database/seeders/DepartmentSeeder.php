<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Example departments (spec §5.2). Names are configurable afterward.
 */
class DepartmentSeeder extends Seeder
{
    private const DEPARTMENTS = [
        'Recepción',
        'Área jurídica',
        'Proyectistas',
        'Escrituración',
        'Administración',
        'Archivo',
        'Dirección',
    ];

    public function run(): void
    {
        foreach (self::DEPARTMENTS as $name) {
            Department::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'active' => true],
            );
        }
    }
}
