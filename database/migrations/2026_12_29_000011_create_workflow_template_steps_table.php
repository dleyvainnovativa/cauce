<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ordered steps belonging to a template VERSION (spec §5.3). Belonging to
 * the version (not the template) is what makes versions immutable.
 *
 * `position` drives sequential ordering (SortableJS). Parallel /
 * conditional branching is a future extension (spec §5.3) — the schema
 * leaves room (e.g. a future `branch_key` / `parallel_group`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_template_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_template_version_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('position')->default(0);

            // Assignment defaults (spec §5.3)
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('default_assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('default_role')->nullable(); // UserRole value fallback

            // Deadline config (feeds DeadlineCalculationService, Phase 2)
            $table->unsignedInteger('max_execution_time')->default(1);
            $table->string('time_unit')->default('hours');       // TimeUnit
            $table->string('deadline_mode')->default('business'); // DeadlineMode
            $table->unsignedTinyInteger('warning_threshold_pct')->nullable(); // override global

            // Requirements
            $table->boolean('requires_approval')->default(false);
            $table->boolean('requires_attachment')->default(false);
            $table->text('completion_criteria')->nullable();

            // Rules (shape consumed in Phase 6)
            $table->json('reminder_rules')->nullable();
            $table->json('escalation_rules')->nullable();

            $table->timestamps();

            $table->index(['workflow_template_version_id', 'position'], 'wts_version_position_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_template_steps');
    }
};
