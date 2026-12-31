<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Authorized pauses (spec §5.6). An open row (null resumed_at) means the
// step clock is currently stopped; feeds the deadline engine's pauses.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_step_pauses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_workflow_step_id')->constrained()->cascadeOnDelete();
            $table->timestamp('paused_at');
            $table->timestamp('resumed_at')->nullable();
            $table->string('reason')->nullable();
            $table->foreignId('paused_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['document_workflow_step_id', 'resumed_at'], 'dsp_step_resumed_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_step_pauses');
    }
};
