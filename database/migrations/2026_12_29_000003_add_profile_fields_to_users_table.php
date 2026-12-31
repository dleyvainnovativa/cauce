<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds Cauce profile fields to the stock users table.
 * Roles themselves live in Spatie's tables; `primary_department_id`
 * is the user's home department for default assignment.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('primary_department_id')->nullable()->after('email')
                ->constrained('departments')->nullOnDelete();
            $table->boolean('active')->default(true)->after('primary_department_id');
            $table->index('active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('primary_department_id');
            $table->dropColumn('active');
        });
    }
};
