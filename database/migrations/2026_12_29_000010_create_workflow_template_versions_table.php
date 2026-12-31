<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Immutable versions of a workflow template (spec §5.3). A new version is
 * created when an admin edits a template; documents reference the exact
 * version they were registered with, so published versions are never
 * mutated in place.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_template_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_template_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->unsignedInteger('estimated_duration_minutes')->nullable();
            $table->json('notification_defaults')->nullable();
            $table->string('status')->default('draft'); // TemplateVersionStatus
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['workflow_template_id', 'version_number'], 'wtv_template_version_unq');
            $table->index('status');
        });

        // Now wire the template's active-version FK.
        Schema::table('workflow_templates', function (Blueprint $table) {
            $table->foreign('current_version_id')
                ->references('id')->on('workflow_template_versions')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('workflow_templates', function (Blueprint $table) {
            $table->dropForeign(['current_version_id']);
        });
        Schema::dropIfExists('workflow_template_versions');
    }
};
