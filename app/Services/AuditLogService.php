<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\DocumentWorkflowStep;

/**
 * Append-only audit writer (spec §5.13). Every workflow transition calls
 * record(); rows are never updated or deleted through the app.
 */
class AuditLogService
{
    public function record(
        string $action,
        ?Document $document = null,
        ?DocumentWorkflowStep $step = null,
        ?string $description = null,
        ?array $old = null,
        ?array $new = null,
        ?string $justification = null,
        ?int $userId = null,
    ): ActivityLog {
        return ActivityLog::create([
            'document_id' => $document?->id,
            'document_workflow_step_id' => $step?->id,
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'description' => $description,
            'old_values' => $old,
            'new_values' => $new,
            'justification' => $justification,
            'created_at' => now(),
        ]);
    }
}
