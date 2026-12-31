<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Configurable escalation policies (spec §5.10). Example ladder:
 *   75% elapsed  → responsible        (level 1, elapsed_pct 75)
 *   100% elapsed → responsible        (level 2, elapsed_pct 100)
 *   +2 business h overdue → supervisor (level 3, overdue_seconds 7200)
 *   +1 business day overdue → notario  (level 4, overdue_seconds 28800)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('escalation_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('active')->default(true);
            $table->string('trigger_type');            // elapsed_pct | overdue_seconds
            $table->unsignedInteger('trigger_value');  // 75, 100, or seconds overdue
            $table->string('recipient');               // responsible|supervisor|notario|admin
            $table->json('channels');                  // ["in_app","email",...]
            $table->unsignedInteger('level')->default(1);
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['active', 'level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('escalation_rules');
    }
};
