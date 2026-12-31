<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Document;

class DocumentCompleted
{
    public function __construct(public Document $document)
    {
    }

    public function key(): string
    {
        return "doc.completed:{$this->document->id}";
    }
}
