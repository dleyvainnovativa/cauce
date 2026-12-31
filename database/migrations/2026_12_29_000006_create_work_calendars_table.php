<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Work calendars (spec §5.6). One default office calendar, plus optional
 * department-specific calendars that override it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_calendars', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('timezone')->default('America/Mexico_City');
            $table->boolean('is_default')->default(false);
            // When set, this calendar applies to a specific department.
            $table->foreignId('department_id')->nullable()->constrained()->cascadeOnDelete();
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['department_id', 'active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_calendars');
    }
};
