<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-event channel preferences (spec §5.9). A row with null user_id is
 * the organizational default; a row with a user_id is that user's own
 * preference. `mandatory` org rules can't be turned off by a user.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('event');     // NotificationEvent
            $table->string('channel');   // NotificationChannel
            $table->boolean('enabled')->default(true);
            $table->boolean('mandatory')->default(false); // org rows only
            $table->timestamps();

            $table->unique(['user_id', 'event', 'channel']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_rules');
    }
};
