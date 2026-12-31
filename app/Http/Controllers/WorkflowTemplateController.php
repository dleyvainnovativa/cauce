<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\DeadlineMode;
use App\Enums\TimeUnit;
use App\Models\Department;
use App\Models\WorkflowTemplate;
use App\Models\WorkflowTemplateStep;
use App\Models\WorkflowTemplateVersion;
use App\Services\WorkflowTemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;

/**
 * Workflow template builder (spec §5.3). The editable surface always
 * targets a DRAFT version; publishing promotes it. See
 * WorkflowTemplateService for the versioning rules.
 *
 * Routes are ready to gate on `can:configurar-flujos` once auth lands.
 */
class WorkflowTemplateController extends Controller
{
    public function __construct(private readonly WorkflowTemplateService $service)
    {
    }

    public function index(): View
    {
        $templates = WorkflowTemplate::with('currentVersion')->orderBy('name')->get();

        return view('flujos.index', compact('templates'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string'],
            'estimated_duration_minutes' => ['nullable', 'integer', 'min:0'],
        ]);

        $template = $this->service->createTemplate($data);

        return redirect()->route('flujos.builder', $template)
            ->with('status', 'Plantilla creada. Agrega los pasos del flujo.');
    }

    /** Open the builder on the current draft (creating one if needed). */
    public function builder(WorkflowTemplate $template): View
    {
        $draft = $this->service->newDraftVersion($template);
        $draft->load(['steps.checklists', 'steps.department', 'steps.defaultAssignee']);

        return view('flujos.builder', [
            'template' => $template,
            'version' => $draft,
            'departments' => Department::active()->orderBy('name')->get(),
            'units' => TimeUnit::cases(),
            'modes' => DeadlineMode::cases(),
        ]);
    }

    public function storeStep(Request $request, WorkflowTemplateVersion $version): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'max_execution_time' => ['required', 'integer', 'min:1'],
            'time_unit' => ['required', 'in:minutes,hours,days'],
            'deadline_mode' => ['required', 'in:business,calendar'],
            'warning_threshold_pct' => ['nullable', 'integer', 'min:1', 'max:100'],
            'requires_approval' => ['sometimes', 'boolean'],
            'requires_attachment' => ['sometimes', 'boolean'],
            'checklist' => ['nullable', 'string'], // one item per line
        ]);

        if (! $version->isDraft()) { throw ValidationException::withMessages(['workflow' => 'Solo se pueden editar versiones en borrador.']); }

        $step = $version->steps()->create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'position' => (int) $version->steps()->max('position') + 1,
            'department_id' => $data['department_id'] ?? null,
            'max_execution_time' => $data['max_execution_time'],
            'time_unit' => $data['time_unit'],
            'deadline_mode' => $data['deadline_mode'],
            'warning_threshold_pct' => $data['warning_threshold_pct'] ?? null,
            'requires_approval' => $request->boolean('requires_approval'),
            'requires_attachment' => $request->boolean('requires_attachment'),
        ]);

        foreach ($this->parseChecklist($data['checklist'] ?? '') as $i => $label) {
            $step->checklists()->create(['label' => $label, 'required' => true, 'position' => $i]);
        }

        return back()->with('status', 'Paso agregado.');
    }

    public function updateStep(Request $request, WorkflowTemplateStep $step): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'max_execution_time' => ['required', 'integer', 'min:1'],
            'time_unit' => ['required', 'in:minutes,hours,days'],
            'deadline_mode' => ['required', 'in:business,calendar'],
            'warning_threshold_pct' => ['nullable', 'integer', 'min:1', 'max:100'],
            'requires_approval' => ['sometimes', 'boolean'],
            'requires_attachment' => ['sometimes', 'boolean'],
            'checklist' => ['nullable', 'string'],
        ]);

        if (! $step->version->isDraft()) { throw ValidationException::withMessages(['workflow' => 'Solo se pueden editar versiones en borrador.']); }

        $step->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'department_id' => $data['department_id'] ?? null,
            'max_execution_time' => $data['max_execution_time'],
            'time_unit' => $data['time_unit'],
            'deadline_mode' => $data['deadline_mode'],
            'warning_threshold_pct' => $data['warning_threshold_pct'] ?? null,
            'requires_approval' => $request->boolean('requires_approval'),
            'requires_attachment' => $request->boolean('requires_attachment'),
        ]);

        // Replace the checklist with the submitted items.
        $step->checklists()->delete();
        foreach ($this->parseChecklist($data['checklist'] ?? '') as $i => $label) {
            $step->checklists()->create(['label' => $label, 'required' => true, 'position' => $i]);
        }

        return back()->with('status', 'Paso actualizado.');
    }

    public function destroyStep(WorkflowTemplateStep $step): RedirectResponse
    {
        if (! $step->version->isDraft()) { throw ValidationException::withMessages(['workflow' => 'Solo se pueden editar versiones en borrador.']); }
        $step->delete();

        return back()->with('status', 'Paso eliminado.');
    }

    /** Persist a new step order from the SortableJS drag-and-drop. */
    public function reorder(Request $request, WorkflowTemplateVersion $version): RedirectResponse
    {
        $data = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer'],
        ]);
        if (! $version->isDraft()) { throw ValidationException::withMessages(['workflow' => 'Solo se pueden editar versiones en borrador.']); }

        foreach (array_values($data['order']) as $position => $stepId) {
            $version->steps()->whereKey($stepId)->update(['position' => $position + 1]);
        }

        return back()->with('status', 'Orden actualizado.');
    }

    public function publish(WorkflowTemplateVersion $version): RedirectResponse
    {
        if ($version->steps()->count() === 0) { throw ValidationException::withMessages(['workflow' => 'Agrega al menos un paso antes de publicar.']); }
        $this->service->publish($version);

        return redirect()->route('flujos.index')
            ->with('status', "Versión {$version->version_number} publicada.");
    }

    public function duplicate(WorkflowTemplate $template): RedirectResponse
    {
        $copy = $this->service->duplicate($template);

        return redirect()->route('flujos.builder', $copy)->with('status', 'Plantilla duplicada.');
    }

    public function toggleActive(WorkflowTemplate $template): RedirectResponse
    {
        $this->service->setActive($template, ! $template->active);

        return back()->with('status', $template->active ? 'Plantilla activada.' : 'Plantilla desactivada.');
    }

    /** @return array<int, string> */
    private function parseChecklist(string $raw): array
    {
        return collect(preg_split('/\r?\n/', $raw))
            ->map(fn ($l) => trim($l))
            ->filter()
            ->values()
            ->all();
    }
}
