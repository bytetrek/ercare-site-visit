<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /pulse: the browser asks every 10 seconds whether anything changed (resources/js/pulse.js).
 *
 * The answer is small, e.g.
 * { "now": 1767000000000, "facilities": { "1": 1767000000123 }, "unread": 3 }
 */
class PulseController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = User::find($request->integer('user'));

        if ($user === null || ! $user->is_active) {
            abort(404);
        }

        // A facility's version is the time it last changed, in milliseconds.
        // Saving an inspection or an issue bumps it (see $touches on those models).
        $versions = [];

        foreach ($user->visibleFacilities() as $facility) {
            $versions[$facility->id] = $facility->updated_at->getTimestampMs();
        }

        return response()->json([
            'now' => now()->getTimestampMs(),
            'facilities' => $versions,
            'unread' => $user->unreadNotifications()->count(),
        ]);
    }
}
