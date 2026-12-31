<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Department;
use App\Services\WorkflowTemplateService;
use Illuminate\Database\Seeder;

/**
 * Example template: "Escritura pública" — a sequential notarial flow,
 * published as v1. Demonstrates departments, deadlines, approvals,
 * attachments and checklists.
 */
class WorkflowTemplateSeeder extends Seeder
{
    public function run(WorkflowTemplateService $service): void
    {
        $dept = fn (string $slug) => Department::where('slug', $slug)->value('id');

        $template = $service->createTemplate([
            'name' => 'Escritura pública',
            'description' => 'Flujo estándar para la elaboración de una escritura pública.',
            'estimated_duration_minutes' => 4 * 8 * 60, // ~4 working days
        ]);

        $version = $template->versions()->first();

        $steps = [
            ['name' => 'Validación documental', 'dept' => 'recepcion', 'time' => 4, 'unit' => 'hours', 'approval' => false, 'attach' => false,
                'checklist' => ['Verificar identificaciones', 'Cotejar anexos']],
            ['name' => 'Revisión jurídica', 'dept' => 'area-juridica', 'time' => 1, 'unit' => 'days', 'approval' => true, 'attach' => false,
                'checklist' => ['Revisar antecedentes', 'Validar personalidad']],
            ['name' => 'Elaboración de proyecto', 'dept' => 'proyectistas', 'time' => 2, 'unit' => 'days', 'approval' => false, 'attach' => true,
                'checklist' => ['Redactar instrumento', 'Revisión ortográfica']],
            ['name' => 'Firma y escrituración', 'dept' => 'escrituracion', 'time' => 1, 'unit' => 'days', 'approval' => false, 'attach' => true,
                'checklist' => ['Agendar firma', 'Recabar firmas']],
            ['name' => 'Autorización', 'dept' => 'direccion', 'time' => 4, 'unit' => 'hours', 'approval' => true, 'attach' => false,
                'checklist' => ['Autorización del notario']],
        ];

        foreach ($steps as $i => $s) {
            $step = $version->steps()->create([
                'name' => $s['name'],
                'position' => $i + 1,
                'department_id' => $dept($s['dept']),
                'max_execution_time' => $s['time'],
                'time_unit' => $s['unit'],
                'deadline_mode' => 'business',
                'requires_approval' => $s['approval'],
                'requires_attachment' => $s['attach'],
            ]);
            foreach ($s['checklist'] as $pos => $label) {
                $step->checklists()->create(['label' => $label, 'required' => true, 'position' => $pos]);
            }
        }

        $service->publish($version);
    }
}
