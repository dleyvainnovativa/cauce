<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\EscalationRule;
use Illuminate\Database\Seeder;

/**
 * Example escalation ladder (spec §5.10). Thresholds, recipients and
 * channels are all editable later in Configuración.
 */
class EscalationRuleSeeder extends Seeder
{
    public function run(): void
    {
        $rules = [
            ['name' => '75% — avisar al responsable', 'trigger_type' => 'elapsed_pct', 'trigger_value' => 75, 'recipient' => 'responsible', 'channels' => ['in_app'], 'level' => 1],
            ['name' => '100% — avisar al responsable', 'trigger_type' => 'elapsed_pct', 'trigger_value' => 100, 'recipient' => 'responsible', 'channels' => ['in_app', 'email'], 'level' => 2],
            ['name' => '+2 h hábiles — avisar al supervisor', 'trigger_type' => 'overdue_seconds', 'trigger_value' => 2 * 3600, 'recipient' => 'supervisor', 'channels' => ['in_app', 'email'], 'level' => 3],
            ['name' => '+1 día hábil — avisar al notario', 'trigger_type' => 'overdue_seconds', 'trigger_value' => 8 * 3600, 'recipient' => 'notario', 'channels' => ['in_app', 'email'], 'level' => 4],
        ];

        foreach ($rules as $r) {
            EscalationRule::firstOrCreate(['name' => $r['name']], array_merge($r, ['active' => true]));
        }
    }
}
