<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Checklist items required to complete a step (spec §5.3). Copied into
 * document step instances at registration time (Phase 4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_step_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_template_step_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->boolean('required')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['workflow_template_step_id', 'position'], 'wsc_step_position_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_step_checklists');
    }
};
