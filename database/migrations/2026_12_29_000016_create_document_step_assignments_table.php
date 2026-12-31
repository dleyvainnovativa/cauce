<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Assignment history for a step (spec §5.4/§5.5). An open row (null
// unassigned_at) is the current responsible.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_step_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_workflow_step_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at');
            $table->timestamp('unassigned_at')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['document_workflow_step_id', 'unassigned_at'], 'dsa_step_unassigned_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_step_assignments');
    }
};
