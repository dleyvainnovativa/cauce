<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Lifecycle of a workflow template version (spec §5.3). Only a published
 * version can be assigned to new documents; editing produces a new draft
 * so in-flight documents are never mutated.
 */
enum TemplateVersionStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::Published => 'Publicada',
            self::Archived => 'Archivada',
        };
    }
}
