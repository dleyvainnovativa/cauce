<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\User;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * Web Push delivery via VAPID (spec §5.9), using minishlink/web-push
 * (pure PHP — no extensions beyond what Hostinger provides). Expired
 * subscriptions (404/410) are pruned so dead devices don't accumulate.
 *
 * Payloads carry only non-confidential text (folio + step); the caller
 * (NotificationService) already builds a push-safe body.
 */
class WebPushSender
{
    public function send(User $user, array $payload): void
    {
        $subscriptions = $user->pushSubscriptions()->get();
        if ($subscriptions->isEmpty()) {
            return;
        }

        $auth = [
            'VAPID' => [
                'subject' => config('webpush.subject'),
                'publicKey' => config('webpush.public_key'),
                'privateKey' => config('webpush.private_key'),
            ],
        ];

        $webPush = new WebPush($auth);
        $body = json_encode([
            'title' => $payload['title'] ?? 'Cauce',
            'body' => $payload['body'] ?? '',
            'url' => $payload['url'] ?? '/',
        ], JSON_UNESCAPED_UNICODE);

        foreach ($subscriptions as $sub) {
            $webPush->queueNotification(
                Subscription::create([
                    'endpoint' => $sub->endpoint,
                    'keys' => ['p256dh' => $sub->public_key, 'auth' => $sub->auth_token],
                ]),
                $body,
            );
        }

        foreach ($webPush->flush() as $report) {
            $endpoint = $report->getRequest()->getUri()->__toString();
            if (! $report->isSuccess()) {
                // 404/410 → the subscription is gone; prune it.
                if (in_array($report->getResponse()?->getStatusCode(), [404, 410], true)) {
                    PushSubscription::where('endpoint', $endpoint)->delete();
                }
            }
        }
    }
}
