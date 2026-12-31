<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\DocumentPriority;
use App\Models\Document;
use App\Models\DocumentWorkflowStep;
use App\Models\User;
use App\Models\WorkflowTemplate;
use App\Services\WorkflowEngineService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Expedientes (spec §5.4) + the user-facing transition actions, which all
 * delegate to WorkflowEngineService so the rules and audit stay in one
 * place. Routes are ready to gate on auth/permissions once auth lands.
 */
class ExpedienteController extends Controller
{
    public function __construct(private readonly WorkflowEngineService $engine)
    {
    }

    public function index(): View
    {
        $documents = Document::with(['currentStep', 'currentAssignee'])
            ->orderByDesc('registered_at')
            ->paginate(25);

        return view('expedientes.index', compact('documents'));
    }

    public function create(): View
    {
        return view('expedientes.create', [
            'templates' => WorkflowTemplate::active()->whereNotNull('current_version_id')->orderBy('name')->get(),
            'priorities' => DocumentPriority::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'document_type' => ['nullable', 'string', 'max:120'],
            'client_reference' => ['nullable', 'string', 'max:120'],
            'workflow_template_id' => ['required', 'exists:workflow_templates,id'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
        ]);

        $document = $this->engine->register($data);

        return redirect()->route('expedientes.show', $document)
            ->with('status', "Expediente {$document->folio} registrado.");
    }

    public function show(Document $document): View
    {
        $document->load([
            'steps.department', 'steps.assignee', 'steps.checklists', 'steps.pauses',
            'currentStep', 'activities.user', 'comments.user', 'template', 'version',
            'attachments.uploader',
        ]);

        return view('expedientes.show', [
            'document' => $document,
            'users' => User::where('active', true)->orderBy('name')->get(),
        ]);
    }

    // --- Transition actions (delegate to the engine) -----------------

    public function submit(Request $request, DocumentWorkflowStep $step): RedirectResponse
    {
        $this->engine->submit($step, $this->actor(), $request->input('checklist', []));

        return back()->with('status', 'Paso enviado.');
    }

    public function approve(DocumentWorkflowStep $step): RedirectResponse
    {
        $this->engine->approve($step, $this->actor());

        return back()->with('status', 'Paso aprobado.');
    }

    public function requestCorrections(Request $request, DocumentWorkflowStep $step): RedirectResponse
    {
        $data = $request->validate(['justification' => ['required', 'string', 'max:500']]);
        $this->engine->requestCorrections($step, $this->actor(), $data['justification']);

        return back()->with('status', 'Correcciones solicitadas.');
    }

    public function pause(Request $request, DocumentWorkflowStep $step): RedirectResponse
    {
        $this->engine->pause($step, $this->actor(), $request->input('reason'));

        return back()->with('status', 'Paso pausado.');
    }

    public function resume(DocumentWorkflowStep $step): RedirectResponse
    {
        $this->engine->resume($step, $this->actor());

        return back()->with('status', 'Paso reanudado.');
    }

    public function reassign(Request $request, DocumentWorkflowStep $step): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $this->engine->reassign($step, User::findOrFail($data['user_id']), $this->actor(), $data['note'] ?? null);

        return back()->with('status', 'Paso reasignado.');
    }

    public function returnTo(Request $request, DocumentWorkflowStep $step): RedirectResponse
    {
        $data = $request->validate(['justification' => ['required', 'string', 'max:500']]);
        $this->engine->returnTo($step, $this->actor(), $data['justification']);

        return back()->with('status', 'Expediente regresado al paso seleccionado.');
    }

    public function cancel(Request $request, Document $document): RedirectResponse
    {
        $data = $request->validate(['justification' => ['required', 'string', 'max:500']]);
        $this->engine->cancel($document, $this->actor(), $data['justification']);

        return back()->with('status', 'Expediente cancelado.');
    }

    /**
     * Acting user. Once auth lands this becomes auth()->user(); the
     * fallback keeps the module demoable before login exists.
     */
    private function actor(): User
    {
        return auth()->user() ?? User::query()->firstOrFail();
    }
}
