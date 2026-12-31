<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\NotificationChannel;
use App\Enums\NotificationEvent;
use App\Jobs\SendNotificationDelivery;
use App\Models\Document;
use App\Models\DocumentWorkflowStep;
use App\Models\Notification;
use App\Models\NotificationDelivery;
use App\Models\NotificationRule;
use App\Models\User;
use Illuminate\Database\QueryException;

/**
 * Fan-out of a notifiable event to its recipients across channels
 * (spec §5.9), with idempotent delivery.
 *
 * Idempotency: deliveries are keyed on (event_key, user, channel) with a
 * unique index. firstOrCreate means a repeated scheduler scan for the
 * same event never double-sends — the row already exists, so we skip.
 * In-app deliveries are written synchronously; email / web-push are
 * queued (database queue, drained by the cron worker).
 */
class NotificationService
{
    /**
     * @param  iterable<User|null>  $recipients
     */
    /**
     * @param  array<int, NotificationChannel>|null  $forceChannels  bypass
     *         user/org rules (used by escalations, whose channels are set
     *         on the rule itself — spec §5.10).
     */
    public function notify(
        NotificationEvent $event,
        iterable $recipients,
        string $eventKey,
        array $ctx = [],
        ?Document $document = null,
        ?DocumentWorkflowStep $step = null,
        ?array $forceChannels = null,
    ): void {
        foreach ($recipients as $user) {
            if (! $user || ! $user->active) {
                continue;
            }

            $channels = $forceChannels ?? $this->channelsFor($user, $event);
            foreach ($channels as $channel) {
                $delivery = $this->claim($event, $eventKey, $user, $channel, $ctx, $document, $step);
                if ($delivery === null) {
                    continue; // already handled → idempotent skip
                }

                if ($channel === NotificationChannel::InApp) {
                    $this->deliverInApp($delivery, $user, $event, $ctx, $document, $step);
                } else {
                    SendNotificationDelivery::dispatch($delivery->id);
                }
            }
        }
    }

    /**
     * Channels enabled for this user+event: org default, overridden by the
     * user's own preference, forced on when the org rule is mandatory.
     *
     * @return array<int, NotificationChannel>
     */
    public function channelsFor(User $user, NotificationEvent $event): array
    {
        $rules = NotificationRule::where('event', $event->value)
            ->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $user->id))
            ->get();

        $channels = [];
        foreach (NotificationChannel::cases() as $channel) {
            $org = $rules->first(fn ($r) => $r->user_id === null && $r->channel === $channel);
            $own = $rules->first(fn ($r) => $r->user_id === $user->id && $r->channel === $channel);

            $enabled = $org?->enabled ?? false;
            if ($own) {
                $enabled = $own->enabled;
            }
            if ($org?->mandatory) {
                $enabled = true; // users can't opt out of mandatory org rules
            }
            if ($enabled) {
                $channels[] = $channel;
            }
        }

        return $channels;
    }

    /** Create the delivery row, or return null if it already existed. */
    private function claim(
        NotificationEvent $event,
        string $eventKey,
        User $user,
        NotificationChannel $channel,
        array $ctx,
        ?Document $document,
        ?DocumentWorkflowStep $step,
    ): ?NotificationDelivery {
        $payload = [
            'title' => $event->title(),
            'body' => $channel->previewMustBeSafe() ? $event->pushBody($ctx) : $event->body($ctx),
            'url' => $ctx['url'] ?? ($document ? "/expedientes/{$document->id}" : null),
            'document_id' => $document?->id,
            'step_id' => $step?->id,
        ];

        try {
            $delivery = NotificationDelivery::firstOrCreate(
                ['event_key' => $eventKey, 'user_id' => $user->id, 'channel' => $channel->value],
                ['event' => $event->value, 'status' => 'pending', 'payload' => $payload],
            );
        } catch (QueryException $e) {
            return null; // lost a race on the unique index — someone else has it
        }

        return $delivery->wasRecentlyCreated ? $delivery : null;
    }

    private function deliverInApp(
        NotificationDelivery $delivery,
        User $user,
        NotificationEvent $event,
        array $ctx,
        ?Document $document,
        ?DocumentWorkflowStep $step,
    ): void {
        Notification::create([
            'user_id' => $user->id,
            'event' => $event->value,
            'title' => $event->title(),
            'body' => $event->body($ctx),
            'document_id' => $document?->id,
            'document_workflow_step_id' => $step?->id,
            'url' => $document ? "/expedientes/{$document->id}" : null,
        ]);

        $delivery->update(['status' => 'sent', 'sent_at' => now(), 'attempts' => 1]);
    }
}
