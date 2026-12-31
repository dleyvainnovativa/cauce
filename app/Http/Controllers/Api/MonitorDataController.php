<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\StepStatus;
use App\Http\Controllers\Controller;
use App\Services\DocumentStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

/**
 * JSON feed for the television monitor's AJAX polling (spec §5.11), now
 * on live data. The server is the authoritative source of deadline
 * status; client-side countdowns between polls are cosmetic.
 *
 * IMPORTANT (spec §5.11): this payload carries only folio, step name,
 * responsible department and remaining/overdue time — never client names,
 * confidential legal information or document contents.
 */
class MonitorDataController extends Controller
{
    public function __construct(private readonly DocumentStatusService $status)
    {
    }

    public function __invoke(): JsonResponse
    {
        return response()->json($this->build());
    }

    /** Shared payload builder — also used by MonitorController for first paint. */
    public function build(): array
    {
        $rows = $this->status->classifyOpenDocuments();
        $summary = $this->status->summary($rows);
        $ranked = $this->status->prioritized(100, $rows);

        $map = fn (Collection $rows) => $rows->map(fn ($r) => [
            'folio' => $r['document']->folio,
            'paso' => $r['document']->currentStep?->name ?? '—',
            'departamento' => $r['document']->currentStep?->department?->name ?? '—',
            'plazo' => $r['status']->humanRemaining(),
        ])->values()->all();

        $vencidos = $ranked->filter(fn ($r) => $r['status']->status === StepStatus::Red);
        $porVencer = $ranked->filter(fn ($r) => $r['status']->status === StepStatus::Amber);

        return [
            'stats' => [
                ['key' => 'activos', 'label' => 'Activos', 'value' => $summary['activos'], 'color' => 'var(--text)', 'note' => 'Expedientes en proceso'],
                ['key' => 'entiempo', 'label' => 'En tiempo', 'value' => $summary['enTiempo'], 'color' => 'var(--green)', 'note' => 'Dentro del plazo'],
                ['key' => 'porvencer', 'label' => 'Por vencer', 'value' => $summary['porVencer'], 'color' => 'var(--amber)', 'note' => 'Atención preventiva'],
                ['key' => 'vencidos', 'label' => 'Vencidos', 'value' => $summary['vencidos'], 'color' => 'var(--red)', 'note' => 'Atención inmediata'],
            ],
            // Up to 50 each so the display can paginate/rotate through them.
            'vencidos' => $map($vencidos->take(50)),
            'vencidosTotal' => $vencidos->count(),
            'porVencer' => $map($porVencer->take(50)),
            'porVencerTotal' => $porVencer->count(),
            'sync' => now()->format('H:i:s'),
        ];
    }
}
