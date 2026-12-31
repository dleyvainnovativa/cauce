<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\DocumentWorkflowStep;
use App\Models\User;

class StepReassigned
{
    public int $ts;
    public function __construct(public DocumentWorkflowStep $step, public User $newUser)
    {
        $this->ts = now()->timestamp;
    }

    public function key(): string
    {
        return "reassigned:{$this->step->id}:{$this->newUser->id}:{$this->ts}";
    }
}
