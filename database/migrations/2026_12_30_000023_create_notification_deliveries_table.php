<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Delivery ledger (spec §5.9). The unique (event_key, user_id, channel)
 * constraint is the idempotency guard: a reminder fires exactly once per
 * recipient per channel, even if the scheduler scans repeatedly.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('event_key');     // stable per event instance
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('channel');        // NotificationChannel
            $table->string('event');          // NotificationEvent
            $table->string('status')->default('pending'); // pending|sent|failed
            $table->unsignedInteger('attempts')->default(0);
            $table->json('payload')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['event_key', 'user_id', 'channel']);
            $table->index(['status', 'channel']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_deliveries');
    }
};
