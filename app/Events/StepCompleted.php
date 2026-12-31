<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\DocumentWorkflowStep;

class StepCompleted
{
    public function __construct(public DocumentWorkflowStep $step)
    {
    }

    public function key(): string
    {
        return "completed:{$this->step->id}";
    }
}
