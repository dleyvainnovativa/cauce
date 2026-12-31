<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\DocumentWorkflowStep;

/** A step became the active responsibility of its assignee. */
class StepAssigned
{
    public int $ts;
    public function __construct(public DocumentWorkflowStep $step)
    {
        $this->ts = $step->started_at?->timestamp ?? now()->timestamp;
    }

    public function key(): string
    {
        return "assigned:{$this->step->id}:{$this->step->assigned_to}:{$this->ts}";
    }
}
