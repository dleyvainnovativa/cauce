<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\NotificationChannel;
use App\Enums\NotificationEvent;
use App\Models\NotificationRule;
use Illuminate\Database\Seeder;

/**
 * Organizational default channel rules (spec §5.9). In-app is mandatory
 * for every event; email defaults on for the important ones; web-push
 * defaults off (opt-in per device). User-specific overrides are layered
 * on top at runtime.
 */
class NotificationRuleSeeder extends Seeder
{
    /** events that also default to email */
    private const EMAIL_ON = [
        NotificationEvent::StepAssigned,
        NotificationEvent::Overdue,
        NotificationEvent::ApprovalRequested,
        NotificationEvent::CorrectionsRequested,
        NotificationEvent::DocumentCompleted,
    ];

    public function run(): void
    {
        foreach (NotificationEvent::cases() as $event) {
            // In-app — always on, mandatory.
            $this->rule($event, NotificationChannel::InApp, true, true);
            // Email — on for key events.
            $this->rule($event, NotificationChannel::Email, in_array($event, self::EMAIL_ON, true), false);
            // Web push — available but off by default (opt-in).
            $this->rule($event, NotificationChannel::WebPush, false, false);
        }
    }

    private function rule(NotificationEvent $event, NotificationChannel $channel, bool $enabled, bool $mandatory): void
    {
        NotificationRule::updateOrCreate(
            ['user_id' => null, 'event' => $event->value, 'channel' => $channel->value],
            ['enabled' => $enabled, 'mandatory' => $mandatory],
        );
    }
}
