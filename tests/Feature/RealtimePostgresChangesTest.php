<?php

namespace Tests\Feature;

use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RealtimePostgresChangesTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-jwt-secret-at-least-32-characters-long';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.supabase.url' => 'https://demo.supabase.co',
            'services.supabase.publishable_key' => 'sb_publishable_test',
            'services.supabase.jwt_secret' => self::SECRET,
            'services.supabase.jwt_kid' => null,
            'services.supabase.token_ttl' => 3600,
        ]);
    }

    public function test_a_logged_in_user_gets_a_signed_authenticated_token_for_their_own_id(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->getJson(route('realtime.token'))->assertOk();
        $response->assertHeader('Cache-Control', 'no-store, private');

        [$header, $claims, $signature] = explode('.', $response->json('token'));

        $expected = rtrim(strtr(base64_encode(hash_hmac('sha256', "$header.$claims", self::SECRET, true)), '+/', '-_'), '=');
        $this->assertSame($expected, $signature);

        $this->assertSame(['alg' => 'HS256', 'typ' => 'JWT'], $this->decode($header));

        $payload = $this->decode($claims);
        $this->assertSame('authenticated', $payload['role']);
        $this->assertSame('authenticated', $payload['aud']);
        $this->assertSame((string) $user->id, $payload['app_user_id']);
        $this->assertSame($payload['exp'], $response->json('expires_at'));
        $this->assertEqualsWithDelta(now()->timestamp + 3600, $payload['exp'], 5);
    }

    public function test_the_key_id_is_sent_when_an_imported_shared_secret_is_used(): void
    {
        config(['services.supabase.jwt_kid' => 'my-key-id']);

        $token = $this->actingAs(User::factory()->create())->getJson(route('realtime.token'))->json('token');

        $this->assertSame('my-key-id', $this->decode(explode('.', $token)[0])['kid']);
    }

    public function test_guests_cannot_get_a_token(): void
    {
        $this->getJson(route('realtime.token'))->assertUnauthorized();
    }

    public function test_no_token_and_no_keys_when_realtime_is_not_configured(): void
    {
        config(['services.supabase.jwt_secret' => null]);
        $user = User::factory()->create();

        $this->actingAs($user)->getJson(route('realtime.token'))->assertNotFound();
        $this->get(route('scholarships.index'))->assertOk()->assertDontSee('supabase-url', false);
    }

    public function test_scholarship_pages_get_the_publishable_key_and_token_url_but_never_the_secret(): void
    {
        $user = User::factory()->create();
        $scholarship = $this->createScholarship();

        $this->actingAs($user)->get(route('scholarships.show', $scholarship))
            ->assertOk()
            ->assertSee('<meta name="supabase-publishable-key" content="sb_publishable_test">', false)
            ->assertSee('<meta name="realtime-token-url" content="'.route('realtime.token').'">', false)
            ->assertSee('<meta name="realtime-user-id" content="'.$user->id.'">', false)
            ->assertSee('data-live-page="scholarship" data-scholarship-id="'.$scholarship->id.'"', false)
            ->assertDontSee(self::SECRET, false);

        $this->get(route('scholarships.index'))->assertOk()->assertSee('data-live-page="catalog"', false);
    }

    public function test_saving_and_removing_still_works_without_any_call_to_supabase(): void
    {
        $user = User::factory()->create();
        $scholarship = $this->createScholarship();

        $this->actingAs($user)->post(route('scholarships.bookmark.store', $scholarship))->assertRedirect();
        $this->assertDatabaseHas('saved_scholarships', ['user_id' => $user->id, 'scholarship_id' => $scholarship->id]);

        $this->delete(route('scholarships.bookmark.destroy', $scholarship))->assertRedirect();
        $this->assertDatabaseMissing('saved_scholarships', ['user_id' => $user->id, 'scholarship_id' => $scholarship->id]);
    }

    /** @return array<string, mixed> */
    private function decode(string $part): array
    {
        return json_decode(base64_decode(strtr($part, '-_', '+/')), true);
    }

    private function createScholarship(): Scholarship
    {
        return Scholarship::forceCreate([
            'name' => 'Test Scholarship '.uniqid(),
            'provider' => 'Test Foundation',
            'level' => 'S2',
            'scholarship_type' => 'full',
            'official_url' => 'https://example.org/apply',
            'last_verified' => today(),
            'year' => 2026,
            'is_active' => true,
        ]);
    }
}
