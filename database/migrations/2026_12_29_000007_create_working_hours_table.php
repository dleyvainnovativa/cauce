<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Working periods within a day (spec §5.6). Multiple rows per weekday
 * express multiple periods / a lunch break (e.g. 09:00–14:00 and
 * 15:00–18:00). Weekday uses ISO-8601 numbering: 1=Mon … 7=Sun.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('working_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_calendar_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday'); // 1..7 (ISO)
            $table->time('open_time');
            $table->time('close_time');
            $table->timestamps();

            $table->index(['work_calendar_id', 'weekday']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('working_hours');
    }
};
