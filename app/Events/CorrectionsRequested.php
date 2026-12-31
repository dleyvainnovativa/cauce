<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\DocumentWorkflowStep;

class CorrectionsRequested
{
    public int $ts;
    public function __construct(public DocumentWorkflowStep $step)
    {
        $this->ts = now()->timestamp;
    }

    public function key(): string
    {
        return "corrections:{$this->step->id}:{$this->ts}";
    }
}
