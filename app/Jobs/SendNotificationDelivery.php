<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\NotificationChannel;
use App\Mail\NotificationMail;
use App\Models\NotificationDelivery;
use App\Services\WebPushSender;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

/**
 * Sends one queued delivery (email or web-push). In-app deliveries are
 * written synchronously by NotificationService and never reach here.
 *
 * Runs on the database queue, drained by the short-lived cron worker
 * (Hostinger model, spec §3). Retries are bounded; a terminal failure is
 * recorded on the delivery row so nothing is lost silently.
 */
class SendNotificationDelivery implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [60, 300];

    public function __construct(public int $deliveryId)
    {
    }

    public function handle(WebPushSender $push): void
    {
        $delivery = NotificationDelivery::with('user')->find($this->deliveryId);
        if (! $delivery || $delivery->status === 'sent' || ! $delivery->user) {
            return;
        }

        $delivery->increment('attempts');

        try {
            match ($delivery->channel) {
                NotificationChannel::Email => Mail::to($delivery->user->email)->send(new NotificationMail($delivery->payload ?? [])),
                NotificationChannel::WebPush => $push->send($delivery->user, $delivery->payload ?? []),
                default => null,
            };

            $delivery->update(['status' => 'sent', 'sent_at' => now(), 'error' => null]);
        } catch (\Throwable $e) {
            $delivery->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 500)]);
            throw $e; // allow the queue to retry within $tries
        }
    }

    public function failed(\Throwable $e): void
    {
        NotificationDelivery::where('id', $this->deliveryId)
            ->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 500)]);
    }
}
