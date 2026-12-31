<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\DocumentStatus;
use App\Models\Department;
use App\Models\Document;
use App\Models\User;
use App\Models\WorkflowTemplate;
use App\Services\WorkflowReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reports & bottleneck analysis (spec §5.12). Gated on `can:ver-reportes`.
 */
class ReportController extends Controller
{
    public function __construct(private readonly WorkflowReportService $reports)
    {
    }

    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        $stepPerformance = $this->reports->stepPerformance($filters);
        $overdueByDepartment = $this->reports->overdueByDepartment($filters);
        $trend = $this->reports->completionTrend($filters);

        // Chart data is assembled here (not in Blade) so the view stays
        // free of inline closures that Blade's @json can't parse.
        $hrs = fn (?int $s) => $s === null ? 0 : round($s / 3600, 1);
        $chartData = [
            'steps' => [
                'labels' => $stepPerformance->pluck('name')->values(),
                'actual' => $stepPerformance->map(fn ($r) => $hrs($r['avgActual']))->values(),
                'expected' => $stepPerformance->map(fn ($r) => $hrs($r['avgExpected']))->values(),
            ],
            'trend' => [
                'labels' => $trend->pluck('week')->values(),
                'data' => $trend->pluck('count')->values(),
            ],
            'overdueDept' => [
                'labels' => $overdueByDepartment->pluck('name')->values(),
                'data' => $overdueByDepartment->pluck('count')->values(),
            ],
        ];

        return view('reportes.index', [
            'filters' => $filters,
            'summary' => $this->reports->summary($filters),
            'stepPerformance' => $stepPerformance,
            'mostDelayed' => $stepPerformance->take(10),
            'overdueByDepartment' => $overdueByDepartment,
            'overdueByEmployee' => $this->reports->overdueByEmployee($filters),
            'employeeWorkload' => $this->reports->employeeWorkload($filters),
            'trend' => $trend,
            'delayReasons' => $this->reports->delayReasons($filters),
            'chartData' => $chartData,
            // filter option lists
            'departments' => Department::active()->orderBy('name')->get(),
            'employees' => User::where('active', true)->orderBy('name')->get(),
            'templates' => WorkflowTemplate::orderBy('name')->get(),
            'documentTypes' => Document::whereNotNull('document_type')->distinct()->orderBy('document_type')->pluck('document_type'),
            'statuses' => DocumentStatus::cases(),
        ]);
    }

    /** CSV export (Excel-compatible, UTF-8 BOM) of one report table. */
    public function export(Request $request, string $report): StreamedResponse
    {
        $filters = $this->filters($request);

        [$headers, $rows] = match ($report) {
            'pasos' => [
                ['Paso', 'Veces', 'Promedio real (s)', 'Promedio esperado (s)', 'Exceso promedio (s)'],
                $this->reports->stepPerformance($filters)->map(fn ($r) => [$r['name'], $r['count'], $r['avgActual'], $r['avgExpected'], $r['avgOverrun']]),
            ],
            'empleados' => [
                ['Empleado', 'Vencidos'],
                $this->reports->overdueByEmployee($filters)->map(fn ($r) => [$r['name'], $r['count']]),
            ],
            'carga' => [
                ['Empleado', 'Tareas abiertas'],
                $this->reports->employeeWorkload($filters)->map(fn ($r) => [$r['name'], $r['count']]),
            ],
            'motivos' => [
                ['Motivo', 'Veces'],
                $this->reports->delayReasons($filters)->map(fn ($r) => [$r['reason'], $r['count']]),
            ],
            default => abort(404),
        };

        $filename = "cauce-reporte-{$report}-" . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'department_id' => ['nullable', 'integer'],
            'employee_id' => ['nullable', 'integer'],
            'document_type' => ['nullable', 'string'],
            'template_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'string'],
        ]);
    }
}
