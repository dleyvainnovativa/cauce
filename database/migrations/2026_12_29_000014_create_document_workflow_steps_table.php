<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-document step instances (spec §5.4/§5.5). Snapshotted from the
 * template version at registration, then owned entirely by the document —
 * template edits never touch these rows. `max_seconds` is pre-converted
 * for the deadline engine (Phase 2).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_workflow_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_template_step_id')->nullable()
                ->constrained('workflow_template_steps')->nullOnDelete();

            // Snapshotted definition
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('position');
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('default_role')->nullable();
            $table->unsignedInteger('max_seconds');
            $table->string('deadline_mode')->default('business');
            $table->unsignedTinyInteger('warning_threshold_pct')->nullable();
            $table->boolean('requires_approval')->default(false);
            $table->boolean('requires_attachment')->default(false);
            $table->text('completion_criteria')->nullable();

            // Live state
            $table->string('status')->default('pending'); // StepInstanceStatus
            $table->boolean('is_paused')->default(false);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['document_id', 'position']);
            $table->index(['status', 'due_at']);        // deadline monitoring (spec §6)
            $table->index(['assigned_to', 'status']);   // "Mis pendientes"
        });

        // Complete the documents → current step pointer now that the table exists.
        Schema::table('documents', function (Blueprint $table) {
            $table->foreign('current_step_id')
                ->references('id')->on('document_workflow_steps')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropForeign(['current_step_id']);
        });
        Schema::dropIfExists('document_workflow_steps');
    }
};
