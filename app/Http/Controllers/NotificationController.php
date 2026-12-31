<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/**
 * In-app notifications (spec §5.9) — JSON feed for the topbar bell, plus
 * mark-as-read endpoints.
 */
class NotificationController extends Controller
{
    public function index(): JsonResponse
    {
        $user = $this->actor();
        $items = $user->notifications()->take(20)->get()
            ->map(fn (Notification $n) => [
                'id' => $n->id,
                'title' => $n->title,
                'body' => $n->body,
                'url' => $n->url,
                'read' => $n->read_at !== null,
                'when' => $n->created_at?->diffForHumans(),
            ]);

        return response()->json([
            'unread' => $user->unreadNotificationsCount(),
            'items' => $items,
        ]);
    }

    public function read(Notification $notification): JsonResponse
    {
        abort_unless($notification->user_id === $this->actor()->id, 403);
        $notification->update(['read_at' => now()]);

        return response()->json(['ok' => true]);
    }

    public function readAll(): JsonResponse
    {
        $this->actor()->notifications()->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['ok' => true]);
    }

    private function actor(): User
    {
        return auth()->user() ?? User::query()->firstOrFail();
    }
}
