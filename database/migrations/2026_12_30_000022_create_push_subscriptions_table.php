<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Web Push subscriptions, tied to a user + device (spec §5.9).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // varchar (not TEXT) so it can be uniquely indexed. Push
            // endpoints fit comfortably in 500 chars; the key length
            // (500 × 4 = 2000 bytes) is within InnoDB's 3072-byte limit.
            $table->string('endpoint', 500);
            $table->string('public_key');  // p256dh
            $table->string('auth_token');   // auth
            $table->string('device_label')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();

            $table->unique('endpoint', 'push_subscriptions_endpoint_unq');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_subscriptions');
    }
};
