<?php

declare(strict_types=1);

use App\Enums\DocumentStatus;
use App\Enums\StepInstanceStatus;
use App\Models\User;
use App\Models\WorkflowTemplate;
use App\Services\WorkflowEngineService;
use App\Services\WorkflowTemplateService;
use Database\Seeders\CalendarSeeder;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Engine behaviour against a real database. Requires a configured test DB
 * (sqlite :memory: is fine). Run: ./vendor/bin/pest --filter=WorkflowEngine
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RoleSeeder::class, DepartmentSeeder::class, CalendarSeeder::class]);

    $this->actor = User::create([
        'name' => 'Tester', 'email' => 't@cauce.mx', 'password' => bcrypt('x'), 'active' => true,
    ]);
    $this->actingAs($this->actor);

    // Build a 2-step template: step 1 plain, step 2 needs approval.
    $templates = app(WorkflowTemplateService::class);
    $template = $templates->createTemplate(['name' => 'Prueba']);
    $version = $template->versions()->first();
    $version->steps()->create(['name' => 'Paso 1', 'position' => 1, 'max_execution_time' => 2, 'time_unit' => 'hours', 'deadline_mode' => 'business']);
    $version->steps()->create(['name' => 'Paso 2', 'position' => 2, 'max_execution_time' => 1, 'time_unit' => 'days', 'deadline_mode' => 'business', 'requires_approval' => true]);
    $templates->publish($version);

    $this->template = $template->refresh();
    $this->engine = app(WorkflowEngineService::class);
});

it('snapshots step instances and activates only the first', function () {
    $doc = $this->engine->register(['title' => 'Exp', 'workflow_template_id' => $this->template->id, 'priority' => 'normal']);

    expect($doc->steps)->toHaveCount(2)
        ->and($doc->folio)->toStartWith('EXP-')
        ->and($doc->steps[0]->status)->toBe(StepInstanceStatus::Active)
        ->and($doc->steps[0]->due_at)->not->toBeNull()   // deadline calculated
        ->and($doc->steps[1]->status)->toBe(StepInstanceStatus::Pending)
        ->and($doc->current_step_id)->toBe($doc->steps[0]->id);
});

it('advances to the next step when a plain step is submitted', function () {
    $doc = $this->engine->register(['title' => 'Exp', 'workflow_template_id' => $this->template->id, 'priority' => 'normal']);

    $this->engine->submit($doc->steps[0], $this->actor);
    $doc->refresh()->load('steps');

    expect($doc->steps[0]->status)->toBe(StepInstanceStatus::Completed)
        ->and($doc->steps[1]->status)->toBe(StepInstanceStatus::Active)
        ->and($doc->current_step_id)->toBe($doc->steps[1]->id);
});

it('holds an approval step until approved, then closes the document', function () {
    $doc = $this->engine->register(['title' => 'Exp', 'workflow_template_id' => $this->template->id, 'priority' => 'normal']);
    $this->engine->submit($doc->steps[0], $this->actor);
    $doc->refresh()->load('steps');

    $this->engine->submit($doc->steps[1], $this->actor); // requires approval → PendingApproval
    expect($doc->steps[1]->refresh()->status)->toBe(StepInstanceStatus::PendingApproval);

    $this->engine->approve($doc->steps[1], $this->actor);
    $doc->refresh();
    expect($doc->status)->toBe(DocumentStatus::Completed)
        ->and($doc->completed_at)->not->toBeNull()
        ->and($doc->current_step_id)->toBeNull();
});

it('records an append-only audit trail', function () {
    $doc = $this->engine->register(['title' => 'Exp', 'workflow_template_id' => $this->template->id, 'priority' => 'normal']);
    expect($doc->activities()->where('action', 'document.registered')->exists())->toBeTrue()
        ->and($doc->activities()->where('action', 'step.activated')->exists())->toBeTrue();
});

it('keeps existing documents unchanged when the template is edited afterwards', function () {
    $doc = $this->engine->register(['title' => 'Exp', 'workflow_template_id' => $this->template->id, 'priority' => 'normal']);
    $originalNames = $doc->steps->pluck('name')->all();

    // Edit the template: new draft, rename a step, publish v2.
    $templates = app(WorkflowTemplateService::class);
    $draft = $templates->newDraftVersion(WorkflowTemplate::find($this->template->id));
    $draft->steps()->first()->update(['name' => 'Paso 1 (modificado)']);
    $templates->publish($draft);

    $doc->refresh()->load('steps');
    expect($doc->steps->pluck('name')->all())->toBe($originalNames) // unchanged
        ->and($doc->workflow_template_version_id)->not->toBe($draft->id);
});
