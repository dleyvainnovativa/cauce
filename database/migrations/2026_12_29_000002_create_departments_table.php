<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Departments (spec §5.2). Names are configurable; a department may
 * carry its own schedule (resolved against work_calendars in Phase 2).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            // Responsible supervisor (nullable; set after users exist).
            $table->foreignId('supervisor_id')->nullable()->constrained('users')->nullOnDelete();
            // When true, this department overrides the general office schedule.
            $table->boolean('has_custom_schedule')->default(false);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index('active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};
