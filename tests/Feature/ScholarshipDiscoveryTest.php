<?php

namespace Tests\Feature;

use App\Models\Scholarship;
use App\Models\ScholarshipDraft;
use App\Models\User;
use App\Services\Discovery\DiscoveryService;
use App\Services\Discovery\RobotsTxt;
use App\Services\PageTextFetcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The discovery tool against a fake site (an IP address, so no DNS lookup) and a
 * fake Gemini. Nothing here touches the internet.
 */
class ScholarshipDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'http://93.184.216.34';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => 'test-key', 'services.discovery.enabled' => true]);
    }

    private function gemini(array $payload): array
    {
        return ['candidates' => [['content' => ['parts' => [['text' => json_encode($payload)]]]]]];
    }

    private function page(string $body): string
    {
        return '<html><body><h1>Page</h1><p>'.str_repeat('Information about scholarships for Indonesian students. ', 6).'</p>'.$body.'</body></html>';
    }

    private function item(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Example Master\'s Award', 'provider' => 'Example Foundation', 'campus' => null, 'level' => 'S2',
            'min_gpa' => 3.0, 'requires_degree_completed' => true, 'min_experience_years' => 2, 'requires_civil_servant' => null,
            'min_age' => null, 'max_age' => null, 'requires_financial_need' => null, 'majors' => [], 'allowed_nationalities' => [],
            'english_test_type' => 'IELTS', 'min_english_score' => 6.5, 'scholarship_type' => 'full', 'study_field_categories' => [],
            'study_countries' => ['United Kingdom'], 'other_requirements' => null, 'required_documents' => ['CV'], 'benefits' => null,
            'open_date' => null, 'deadline' => '2027-01-31', 'announcement_date' => null,
            'official_url' => self::SITE.'/scholarships/masters', 'contact_info' => null, 'year' => 2027,
        ];
    }

    /** A home page that only links out, and one scholarship page. */
    private function fakeSite(array $geminiReplies, string $robots = "User-agent: *\nDisallow: /private/"): void
    {
        $home = $this->page('
            <a href="/scholarships/masters">Master\'s scholarship</a>
            <a href="/private/admin-list">Internal list</a>
            <a href="/news/2026/winners">News</a>
            <a href="/de/stipendien">Deutsch</a>
            <a href="https://other.example/scholarship">Other site</a>');

        $sequence = Http::sequence();
        foreach ($geminiReplies as $reply) {
            $sequence->push($this->gemini($reply));
        }

        Http::fake([
            'generativelanguage.googleapis.com/*' => $sequence,
            self::SITE.'/robots.txt' => Http::response($robots, 200, ['Content-Type' => 'text/plain']),
            self::SITE.'/scholarships/masters' => Http::response($this->page('<p>Apply by 31 January.</p>'), 200, ['Content-Type' => 'text/html']),
            self::SITE.'/' => Http::response($home, 200, ['Content-Type' => 'text/html']),
            '*' => Http::response('not found', 404),
        ]);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true])->save();

        return $user;
    }

    private function draft(array $attrs = []): ScholarshipDraft
    {
        return ScholarshipDraft::forceCreate($attrs + [
            'source_url' => self::SITE.'/scholarships/masters',
            'source_text' => 'Example Master\'s Award. Applicants need IELTS 6.5.',
            'data' => $this->item(),
            'status' => ScholarshipDraft::PENDING,
        ]);
    }

    public function test_finds_a_scholarship_page_and_saves_it_only_as_a_draft(): void
    {
        $this->fakeSite([
            ['scholarships' => []],          // home page: no scholarship written on it
            ['links' => [1, 99]],            // pick link 1; 99 does not exist and is ignored
            ['scholarships' => [$this->item()]],
        ]);

        $this->artisan('scholarships:discover', ['urls' => [self::SITE.'/'], '--delay' => 0])->assertSuccessful();

        $draft = ScholarshipDraft::sole();
        $this->assertSame(ScholarshipDraft::PENDING, $draft->status);
        $this->assertSame(self::SITE.'/scholarships/masters', $draft->source_url);
        $this->assertSame('Example Master\'s Award', $draft->data['name']);
        $this->assertSame(0, Scholarship::count(), 'Discovery must never publish a scholarship');

        // Noise and other sites never reach the AI, let alone get fetched.
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), '/news/') || str_contains($r->url(), '/de/') || str_contains($r->url(), 'other.example'));
        $prompts = collect(Http::recorded())
            ->map(fn (array $pair) => $pair[0])
            ->filter(fn (Request $r) => str_contains($r->url(), 'generativelanguage'))
            ->map(fn (Request $r) => json_encode($r->data(), JSON_UNESCAPED_SLASHES));
        $linkPrompt = $prompts->first(fn (string $p) => str_contains($p, 'Links found on'));
        $this->assertStringContainsString('/scholarships/masters', $linkPrompt);
        $this->assertStringNotContainsString('/news/', $linkPrompt);
        $this->assertStringNotContainsString('other.example', $linkPrompt);
    }

    public function test_robots_txt_disallowed_pages_are_not_read(): void
    {
        $this->fakeSite([
            ['scholarships' => []],
            ['links' => [2]], // /private/admin-list
        ]);

        $this->artisan('scholarships:discover', ['urls' => [self::SITE.'/'], '--delay' => 0])
            ->expectsOutputToContain('robots.txt')
            ->assertSuccessful();

        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), '/private/'));
        $this->assertSame(0, ScholarshipDraft::count());
    }

    public function test_a_site_that_blocks_bots_is_reported_and_costs_no_ai_call(): void
    {
        Http::fake([
            self::SITE.'/robots.txt' => Http::response('', 404),
            self::SITE.'/*' => Http::response('Forbidden', 403),
            'generativelanguage.googleapis.com/*' => Http::response($this->gemini(['scholarships' => []])),
        ]);

        $this->artisan('scholarships:discover', ['urls' => [self::SITE.'/'], '--delay' => 0])
            ->expectsOutputToContain('blocks automated requests (403)')
            ->assertSuccessful();

        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'generativelanguage'));
        $this->assertSame(0, ScholarshipDraft::count());
    }

    public function test_internal_addresses_are_refused(): void
    {
        Http::fake();

        $this->artisan('scholarships:discover', ['urls' => ['http://127.0.0.1/'], '--delay' => 0])->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_scholarships_already_in_qualora_or_in_the_drafts_are_not_drafted_again(): void
    {
        Scholarship::forceCreate([
            'name' => 'example master\'s award', 'provider' => 'Example Foundation', 'official_url' => 'https://example.org',
            'last_verified' => today(), 'year' => 2027, 'is_active' => true,
        ]);
        $this->fakeSite([
            ['scholarships' => [$this->item(['name' => 'Second Award'])]],
            ['links' => [1]],
            ['scholarships' => [$this->item(), $this->item(['name' => 'Second Award'])]],
        ]);

        $this->artisan('scholarships:discover', ['urls' => [self::SITE.'/'], '--delay' => 0])->assertSuccessful();

        $this->assertSame(['Second Award'], ScholarshipDraft::all()->pluck('data.name')->all());
    }

    public function test_pages_that_gave_drafts_recently_are_not_read_again(): void
    {
        $this->draft();
        $this->fakeSite([
            ['scholarships' => []],
            ['links' => [1]],
        ]);

        $this->artisan('scholarships:discover', ['urls' => [self::SITE.'/'], '--delay' => 0])
            ->expectsOutputToContain('already gave drafts')
            ->assertSuccessful();

        Http::assertNotSent(fn (Request $r) => $r->url() === self::SITE.'/scholarships/masters');
    }

    public function test_robots_rules_longest_match_wins_and_a_group_for_us_wins_over_star(): void
    {
        $robots = new RobotsTxt(new PageTextFetcher);

        $this->assertSame(
            [['allow' => false, 'path' => '/private/'], ['allow' => true, 'path' => '/private/public']],
            $robots->parse("User-agent: *\nDisallow: /private/\nAllow: /private/public\n\nUser-agent: OtherBot\nDisallow: /"),
        );
        $this->assertSame(
            [['allow' => false, 'path' => '/']],
            $robots->parse("User-agent: *\nDisallow:\n\nUser-agent: QualoraBot\nDisallow: /"),
        );

        Http::fake([self::SITE.'/robots.txt' => Http::response("User-agent: *\nDisallow: /private/\nAllow: /private/public\nDisallow: /*.pdf$")]);
        $this->assertFalse($robots->allows(self::SITE.'/private/list'));
        $this->assertTrue($robots->allows(self::SITE.'/private/public/page'));
        $this->assertFalse($robots->allows(self::SITE.'/guide.pdf'));
        $this->assertTrue($robots->allows(self::SITE.'/guide.pdf?download=1'));
        $this->assertTrue($robots->allows(self::SITE.'/scholarships'));
    }

    public function test_drafts_page_is_admin_only(): void
    {
        $this->get(route('admin.drafts.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('admin.drafts.index'))->assertForbidden();

        $this->draft();
        $this->actingAs($this->admin())->get(route('admin.drafts.index'))
            ->assertOk()
            ->assertSee('Example Master&#039;s Award', false)
            ->assertSee(self::SITE.'/scholarships/masters');
    }

    public function test_reviewing_opens_the_import_screen_and_saving_approves_ticked_and_discards_unticked(): void
    {
        $kept = $this->draft();
        $dropped = $this->draft(['data' => $this->item(['name' => 'Not Relevant Award'])]);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.drafts.review', $kept))->assertRedirect(route('admin.scholarships.import'));
        $this->get(route('admin.scholarships.import'))
            ->assertOk()
            ->assertSee('came from the discovery tool')
            ->assertSee('Applicants need IELTS 6.5.');

        $this->post(route('admin.scholarships.import.store'), ['items' => [
            0 => [
                'include' => '1', 'name' => 'Example Master\'s Award', 'provider' => 'Example Foundation', 'year' => 2027,
                'level' => 'S2', 'requires_degree_completed' => '1', 'min_experience_years' => '2',
                'study_countries' => ['United Kingdom'], 'is_active' => '1',
                'official_url' => self::SITE.'/scholarships/masters', 'last_verified' => today()->toDateString(),
            ],
            1 => ['name' => 'Not Relevant Award'],
        ]])->assertRedirect(route('admin.drafts.index'));

        $scholarship = Scholarship::sole();
        $this->assertTrue($scholarship->requires_degree_completed);
        $this->assertSame('2.0', $scholarship->min_experience_years);

        $this->assertSame(ScholarshipDraft::APPROVED, $kept->fresh()->status);
        $this->assertSame($scholarship->id, $kept->fresh()->scholarship_id);
        $this->assertSame($admin->id, $kept->fresh()->reviewed_by);
        $this->assertSame(ScholarshipDraft::DISCARDED, $dropped->fresh()->status);
    }

    public function test_leave_for_later_keeps_drafts_pending_and_discard_closes_them(): void
    {
        $draft = $this->draft();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.drafts.review', $draft));
        $this->delete(route('admin.scholarships.import.discard'), ['keep' => '1'])->assertRedirect(route('admin.drafts.index'));
        $this->assertSame(ScholarshipDraft::PENDING, $draft->fresh()->status);

        $this->delete(route('admin.drafts.discard', $draft))->assertRedirect(route('admin.drafts.index'));
        $this->assertSame(ScholarshipDraft::DISCARDED, $draft->fresh()->status);
        $this->assertSame(0, Scholarship::count());
    }

    public function test_dry_run_saves_nothing(): void
    {
        $this->fakeSite([
            ['scholarships' => []],
            ['links' => [1]],
            ['scholarships' => [$this->item()]],
        ]);

        $this->artisan('scholarships:discover', ['urls' => [self::SITE.'/'], '--delay' => 0, '--dry-run' => true])
            ->expectsOutputToContain('Would draft: Example Master\'s Award')
            ->expectsOutputToContain('Dry run: nothing was saved.')
            ->assertSuccessful();

        $this->assertSame(0, ScholarshipDraft::count());
    }

    public function test_names_that_differ_only_in_punctuation_or_a_bracketed_abbreviation_are_one_scholarship(): void
    {
        $key = fn (string $n) => DiscoveryService::nameKey($n);

        $this->assertSame($key('Study Scholarships – Music'), $key('Study Scholarships - Music'));
        $this->assertSame($key('Summer Courses for Graduates (HSK)'), $key('summer courses  for graduates'));
        $this->assertNotSame($key('Study Scholarships - Music'), $key('Study Scholarships - Architecture'));
    }

    public function test_switched_off_the_tool_is_hidden_everywhere(): void
    {
        config(['services.discovery.enabled' => false]);
        Http::fake();
        $draft = $this->draft();
        $admin = $this->admin();

        $this->artisan('scholarships:discover', ['urls' => [self::SITE.'/'], '--delay' => 0])
            ->expectsOutputToContain('switched off')
            ->assertFailed();
        Http::assertNothingSent();

        $this->actingAs($admin)->get(route('admin.drafts.index'))->assertNotFound();
        $this->actingAs($admin)->post(route('admin.drafts.review', $draft))->assertNotFound();
        $this->actingAs($admin)->get(route('admin.scholarships.index'))->assertOk()->assertDontSee('Discovered drafts');
    }
}
