<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Document;

/**
 * Generates a unique expediente folio: EXP-YYYY-NNNN, sequential per
 * year. Call inside the engine's transaction; the unique index on
 * documents.folio is the final guard against races.
 */
class FolioGenerator
{
    public function generate(?int $year = null): string
    {
        $year ??= (int) now()->year;
        $prefix = "EXP-{$year}-";

        $last = Document::where('folio', 'like', $prefix . '%')
            ->orderByDesc('folio')
            ->value('folio');

        $next = $last ? ((int) substr($last, -4)) + 1 : 1;

        return sprintf('%s%04d', $prefix, $next);
    }
}
