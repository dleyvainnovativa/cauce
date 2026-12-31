<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Expedientes (spec §5.4). Each references the exact template VERSION it
 * was registered with, so later template edits never affect it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('folio')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('document_type')->nullable();
            $table->string('client_reference')->nullable();

            $table->foreignId('workflow_template_id')->constrained()->restrictOnDelete();
            $table->foreignId('workflow_template_version_id')->constrained()->restrictOnDelete();

            $table->string('priority')->default('normal'); // DocumentPriority
            $table->string('status')->default('active');    // DocumentStatus

            // Denormalized pointers for fast dashboards/monitor (FK added
            // in the step-instances migration, since that table is created next).
            $table->unsignedBigInteger('current_step_id')->nullable();
            $table->foreignId('current_assignee_id')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamp('registered_at')->nullable();
            $table->timestamp('estimated_completion_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            // Hot paths for deadline monitoring (spec §6).
            $table->index(['status', 'priority']);
            $table->index('current_assignee_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
