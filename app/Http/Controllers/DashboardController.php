<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\DocumentStatusService;
use Illuminate\Contracts\View\View;

/**
 * Inicio — general operational dashboard (spec §5.1), now driven by live
 * data from DocumentStatusService (Phase 5). Permission-scoping of what
 * each role sees is layered on once auth lands.
 */
class DashboardController extends Controller
{
    public function __construct(private readonly DocumentStatusService $status)
    {
    }

    public function index(): View
    {
        $actor = auth()->user() ?? User::query()->first();

        // Classify open documents ONCE and share it across the three
        // aggregations (previously each re-queried + re-computed).
        $rows = $this->status->classifyOpenDocuments();
        $summary = $this->status->summary($rows);

        $stats = [
            ['label' => 'Expedientes activos', 'value' => $summary['activos'], 'color' => '#334a40', 'note' => 'En todas las áreas'],
            ['label' => 'En tiempo', 'value' => $summary['enTiempo'], 'color' => '#207457', 'note' => $this->pct($summary['enTiempo'], $summary['activos']) . ' de los activos'],
            ['label' => 'Próximos a vencer', 'value' => $summary['porVencer'], 'color' => '#a66c14', 'note' => 'Requieren atención preventiva'],
            ['label' => 'Vencidos', 'value' => $summary['vencidos'], 'color' => '#b83938', 'note' => 'Requieren atención inmediata'],
        ];

        $priority = $this->status->prioritized(5, $rows)->map(function ($r) {
            $doc = $r['document'];
            $step = $doc->currentStep;

            return [
                'folio' => $doc->folio,
                'tipo' => $doc->document_type ?? $doc->title,
                'paso' => $step?->name ?? '—',
                'departamento' => $step?->department?->name ?? '—',
                'plazo' => $r['status']->humanRemaining(),
                'status' => $r['status']->status,
            ];
        })->all();

        $pendientes = $actor
            ? $this->status->pendientesFor($actor)->take(5)->map(fn ($r) => [
                'titulo' => $r['step']->name,
                'folio' => $r['step']->document->folio,
                'tipo' => $r['step']->document->document_type ?? $r['step']->document->title,
                'plazo' => $r['status']->humanRemaining(),
                'status' => $r['status']->status,
            ])->all()
            : [];

        $workload = $this->status->workloadByDepartment($rows)->all();

        $activity = ActivityLog::with('user')->latest('created_at')->take(5)->get()->map(fn ($a) => [
            'icon' => $this->icon($a->action),
            'tone' => str_contains($a->action, 'cancel') || str_contains($a->action, 'corrections') ? 'red' : 'ok',
            'titulo' => $a->description ?? $a->action,
            'detalle' => trim(($a->document?->folio ?? '') . ' · ' . ($a->user?->name ?? 'Sistema'), ' ·'),
            'cuando' => $a->created_at?->diffForHumans() ?? '',
        ])->all();

        return view('dashboard.index', [
            'firstName' => explode(' ', $actor?->name ?? 'equipo')[0],
            'activosTotal' => $summary['activos'],
            'pendientesCount' => count($pendientes),
            'stats' => $stats,
            'priority' => $priority,
            'pendientes' => $pendientes,
            'workload' => $workload,
            'activity' => $activity,
        ]);
    }

    private function pct(int $part, int $total): string
    {
        return $total ? round($part / $total * 100) . '%' : '0%';
    }

    private function icon(string $action): string
    {
        return match (true) {
            str_contains($action, 'registered') => '＋',
            str_contains($action, 'completed') => '✓',
            str_contains($action, 'corrections'), str_contains($action, 'cancel') => '!',
            default => '→',
        };
    }
}
