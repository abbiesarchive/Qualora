<?php

namespace App\Services;

use App\Models\User;

/**
 * Issues short-lived Supabase tokens so the browser can subscribe to Supabase Realtime
 * Postgres Changes (live database changes) while login stays in Laravel Breeze.
 *
 * The token has role "authenticated" and a custom "app_user_id" claim. The RLS policies in
 * the enable_realtime_postgres_changes migration use that claim, so a student only gets change
 * events for their own saved_scholarships rows. The anon key alone still reads nothing.
 *
 * The signing secret is server-only (.env). Signed HS256 with the project's JWT secret
 * (Supabase dashboard > Project Settings > JWT Keys).
 */
class SupabaseRealtimeToken
{
    public function enabled(): bool
    {
        return filled(config('services.supabase.url'))
            && filled(config('services.supabase.publishable_key'))
            && filled(config('services.supabase.jwt_secret'));
    }

    /** @return array{token: string, expires_at: int} */
    public function issue(User $user): array
    {
        $now = now()->getTimestamp();
        $expiresAt = $now + max(60, (int) config('services.supabase.token_ttl', 3600));

        $header = ['alg' => 'HS256', 'typ' => 'JWT'];
        if (filled(config('services.supabase.jwt_kid'))) {
            $header['kid'] = (string) config('services.supabase.jwt_kid');
        }

        $claims = [
            'role' => 'authenticated',
            'aud' => 'authenticated',
            'iat' => $now,
            'exp' => $expiresAt,
            // Our users table uses integer ids; Supabase's "sub" is meant for auth.users UUIDs,
            // so the id goes in its own claim, read by the RLS policy with auth.jwt().
            'app_user_id' => (string) $user->getKey(),
        ];

        $signingInput = self::base64Url(json_encode($header)).'.'.self::base64Url(json_encode($claims));
        $signature = hash_hmac('sha256', $signingInput, (string) config('services.supabase.jwt_secret'), true);

        return [
            'token' => $signingInput.'.'.self::base64Url($signature),
            'expires_at' => $expiresAt,
        ];
    }

    private static function base64Url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
