<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only audit history (spec §5.13). Written by AuditLogService on
 * every transition. Regular users must not modify or delete these rows
 * (enforced at the app layer — no update/delete paths are exposed).
 * Only created_at is kept; rows are never updated.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('document_workflow_step_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // actor
            $table->string('action');            // e.g. step.completed
            $table->string('description')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('justification')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['document_id', 'created_at']);
            $table->index('action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_activity_logs');
    }
};
