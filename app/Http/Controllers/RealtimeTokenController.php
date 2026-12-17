<?php

namespace App\Http\Controllers;

use App\Services\SupabaseRealtimeToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Gives the logged-in student's browser a short-lived token for Supabase Realtime.
 * Called by resources/js/realtime.js on connect and whenever the token is about to expire.
 */
class RealtimeTokenController extends Controller
{
    public function __invoke(Request $request, SupabaseRealtimeToken $tokens): JsonResponse
    {
        abort_unless($tokens->enabled(), 404);

        return response()
            ->json($tokens->issue($request->user()))
            ->header('Cache-Control', 'no-store');
    }
}
