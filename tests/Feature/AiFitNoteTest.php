<?php

namespace Tests\Feature;

use App\Models\AiFitNote;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiFitNoteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => 'test-key']);
    }

    private function scholarship(): Scholarship
    {
        return Scholarship::forceCreate([
            'name' => 'Leader Scholarship',
            'provider' => 'Test Foundation',
            'level' => 'S2',
            'other_requirements' => 'Active in student organizations. Has a community project.',
            'official_url' => 'https://example.org/apply',
            'last_verified' => today(),
            'year' => 2026,
            'is_active' => true,
        ]);
    }

    private function studentWithExperience(): User
    {
        $user = User::factory()->create();
        $profile = $user->profile()->create(['major' => 'Informatika', 'semester' => 3]);
        $profile->experiences()->create([
            'experience_type' => 'Organization',
            'experience_name' => 'BEM Treasurer',
            'description' => 'Managed the student union budget.',
        ]);

        return $user;
    }

    private function reply(array $payload): array
    {
        return ['candidates' => [['content' => ['parts' => [['text' => json_encode($payload)]]]]]];
    }

    private function good(): array
    {
        return $this->reply([
            'summary' => 'Your organization work relates well to what this scholarship looks for.',
            'connections' => [
                ['requirement' => 'Active in student organizations', 'experience' => 'BEM Treasurer', 'note' => 'Your BEM role shows organization experience. Mention it in your essay.'],
                // Invented requirement: not in the scholarship data, must be dropped.
                ['requirement' => 'Must have won a national competition', 'experience' => 'BEM Treasurer', 'note' => 'Invented.'],
                // Invented experience: not in the student profile, must be dropped.
                ['requirement' => 'Has a community project', 'experience' => 'Red Cross volunteer', 'note' => 'Invented.'],
            ],
            'gaps' => ['Consider describing a community project you have joined.'],
        ]);
    }

    public function test_guests_cannot_call_the_endpoint(): void
    {
        Http::fake();

        $this->post(route('ai.fit-note'), ['scholarship_id' => 1])->assertRedirect(route('login'));
        Http::assertNothingSent();
    }

    public function test_keeps_only_grounded_connections_and_caches_them(): void
    {
        Http::fake(['*' => Http::response($this->good())]);
        $user = $this->studentWithExperience();
        $s = $this->scholarship();

        $this->actingAs($user)->post(route('ai.fit-note'), ['scholarship_id' => $s->id])->assertRedirect();

        $note = AiFitNote::where('user_id', $user->id)->where('scholarship_id', $s->id)->sole();
        $this->assertCount(1, $note->content['connections']);
        $this->assertSame('BEM Treasurer', $note->content['connections'][0]['experience']);

        // Second click with nothing changed uses the cache: still one request in total.
        $this->actingAs($user)->post(route('ai.fit-note'), ['scholarship_id' => $s->id]);
        Http::assertSentCount(1);

        $this->actingAs($user)->get(route('scholarships.show', $s))
            ->assertOk()
            ->assertSee('Active in student organizations')
            ->assertDontSee('national competition')
            ->assertDontSee('Red Cross volunteer');
    }

    public function test_only_sends_what_the_note_needs(): void
    {
        Http::fake(['*' => Http::response($this->good())]);
        $user = $this->studentWithExperience();
        $user->profile->update(['age' => 20, 'has_financial_need' => true, 'campus' => 'Secret Campus']);

        $this->actingAs($user)->post(route('ai.fit-note'), ['scholarship_id' => $this->scholarship()->id]);

        Http::assertSent(function ($request) use ($user) {
            $body = json_encode($request->data());

            return str_contains($body, 'BEM Treasurer')
                && ! str_contains($body, $user->email)
                && ! str_contains($body, 'Secret Campus')
                && ! str_contains($body, 'has_financial_need');
        });
    }

    public function test_asks_for_experiences_before_calling_the_ai(): void
    {
        Http::fake();
        $user = User::factory()->create();
        $user->profile()->create(['major' => 'Informatika']);
        $s = $this->scholarship();

        $this->actingAs($user)->post(route('ai.fit-note'), ['scholarship_id' => $s->id])
            ->assertSessionHas('fit_note_error');
        Http::assertNothingSent();
    }

    public function test_invalid_ai_output_shows_an_error_and_saves_nothing(): void
    {
        Http::fake(['*' => Http::response($this->reply(['summary' => 'x']))]);
        $user = $this->studentWithExperience();

        $this->actingAs($user)->post(route('ai.fit-note'), ['scholarship_id' => $this->scholarship()->id])
            ->assertSessionHas('fit_note_error');

        $this->assertDatabaseCount('ai_fit_notes', 0);
    }

    public function test_the_page_never_calls_the_ai_and_flags_a_stale_note(): void
    {
        Http::fake(['*' => Http::response($this->good())]);
        $user = $this->studentWithExperience();
        $s = $this->scholarship();
        $this->actingAs($user)->post(route('ai.fit-note'), ['scholarship_id' => $s->id]);

        $user->profile->experiences()->create(['experience_type' => 'Achievement', 'experience_name' => 'Hackathon winner']);

        // fresh(): in tests the same User object is reused across requests, with relations already loaded.
        $this->actingAs($user->fresh())->get(route('scholarships.show', $s))
            ->assertOk()
            ->assertSee('Your profile or this scholarship changed since this note was written.');
        Http::assertSentCount(1);
    }

    public function test_notes_are_deleted_with_the_account(): void
    {
        Http::fake(['*' => Http::response($this->good())]);
        $user = $this->studentWithExperience();
        $this->actingAs($user)->post(route('ai.fit-note'), ['scholarship_id' => $this->scholarship()->id]);
        $this->assertDatabaseCount('ai_fit_notes', 1);

        $user->delete();

        $this->assertDatabaseCount('ai_fit_notes', 0);
    }
}
