<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Escalation policy (spec §5.10). */
class EscalationRule extends Model
{
    protected $fillable = ['name', 'active', 'trigger_type', 'trigger_value', 'recipient', 'channels', 'level', 'department_id'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'channels' => 'array', 'trigger_value' => 'integer', 'level' => 'integer'];
    }

    public function scopeActive($query) { return $query->where('active', true); }
}
