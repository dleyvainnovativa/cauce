<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Per-instance checklist items (spec §5.4), snapshotted from the template.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_step_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_workflow_step_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->boolean('required')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->boolean('completed')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['document_workflow_step_id', 'position'], 'dsc_step_position_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_step_checklists');
    }
};
