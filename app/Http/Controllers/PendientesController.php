<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DocumentStatusService;
use Illuminate\Contracts\View\View;

/**
 * "Mis pendientes" (spec §5.8) — the viewer's open assigned steps, sorted
 * by urgency. Uses auth()->user() once auth lands; falls back to the
 * first user so the module is demoable now.
 */
class PendientesController extends Controller
{
    public function __construct(private readonly DocumentStatusService $status)
    {
    }

    public function index(): View
    {
        $actor = auth()->user() ?? User::query()->firstOrFail();
        $pendientes = $this->status->pendientesFor($actor);

        return view('pendientes.index', [
            'pendientes' => $pendientes,
            'pendientesCount' => $pendientes->count(),
            'actor' => $actor,
        ]);
    }
}
