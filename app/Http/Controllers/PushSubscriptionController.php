<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Web Push subscription management (spec §5.9). Subscriptions are tied to
 * the user + device; the browser calls these after an explicit opt-in.
 */
class PushSubscriptionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'string'],
            'keys.p256dh' => ['required', 'string'],
            'keys.auth' => ['required', 'string'],
            'device_label' => ['nullable', 'string', 'max:120'],
        ]);

        PushSubscription::updateOrCreate(
            ['endpoint' => $data['endpoint']],
            [
                'user_id' => $this->actor()->id,
                'public_key' => $data['keys']['p256dh'],
                'auth_token' => $data['keys']['auth'],
                'device_label' => $data['device_label'] ?? null,
                'last_used_at' => now(),
            ],
        );

        return response()->json(['ok' => true], 201);
    }

    public function destroy(Request $request): JsonResponse
    {
        $endpoint = $request->validate(['endpoint' => ['required', 'string']])['endpoint'];
        PushSubscription::where('endpoint', $endpoint)->where('user_id', $this->actor()->id)->delete();

        return response()->json(['ok' => true]);
    }

    private function actor(): User
    {
        return auth()->user() ?? User::query()->firstOrFail();
    }
}
