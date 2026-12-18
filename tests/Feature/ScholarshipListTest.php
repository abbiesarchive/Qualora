<?php

namespace Tests\Feature;

use App\Models\Scholarship;
use App\Models\ScholarshipStudyRequirement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScholarshipListTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('scholarships.index'))->assertRedirect('/login');
    }

    public function test_user_can_search_and_filter_scholarships(): void
    {
        $user = User::factory()->create();
        $active = $this->createScholarship([
            'name' => 'Tech Merit Award',
            'provider' => 'North Foundation',
            'scholarship_type' => 'full',
            'is_active' => true,
            'open_date' => today()->subDay(),
            'deadline' => today(),
        ]);
        $this->actingAs($user)
            ->get(route('scholarships.index', ['search' => 'Tech', 'type' => 'full']))
            ->assertOk()
            ->assertSee($active->name)
            ->assertSee($active->provider)
            ->assertSeeInOrder(['Search scholarships', 'Scholarship type', 'Country'])
            ->assertSee('Apply')
            ->assertSee('Minimum GPA')
            ->assertSee('Open date')
            ->assertSee('View detail')
            ->assertDontSee('Inactive');
    }

    public function test_user_can_filter_scholarships_by_location(): void
    {
        $user = User::factory()->create();
        $domestic = $this->createScholarship([
            'name' => 'Domestic Grant',
            'study_countries' => ['Indonesia'],
            'deadline' => null,
        ]);
        $this->createScholarship([
            'name' => 'Abroad Grant',
            'study_countries' => ['Japan'],
            'deadline' => null,
        ]);

        $this->actingAs($user)
            ->get(route('scholarships.index', ['location' => 'domestic']))
            ->assertOk()
            ->assertSee($domestic->name)
            ->assertDontSee('Abroad Grant');
    }

    public function test_user_can_filter_scholarships_by_multiple_countries(): void
    {
        $user = User::factory()->create();
        $finland = $this->createScholarship(['name' => 'Finland Grant']);
        $indonesia = $this->createScholarship(['name' => 'Indonesia Grant']);
        $canada = $this->createScholarship(['name' => 'Canada Grant']);

        ScholarshipStudyRequirement::create([
            'scholarship_id' => $finland->id,
            'study_country' => 'Finland',
        ]);
        ScholarshipStudyRequirement::create([
            'scholarship_id' => $indonesia->id,
            'study_country' => 'Indonesia',
        ]);
        ScholarshipStudyRequirement::create([
            'scholarship_id' => $canada->id,
            'study_country' => 'Canada',
        ]);

        $this->actingAs($user)
            ->get(route('scholarships.index', ['countries' => ['Finland', 'Indonesia']]))
            ->assertOk()
            ->assertSee($finland->name)
            ->assertSee($indonesia->name)
            ->assertDontSee($canada->name)
            ->assertSee('selectedCountries')
            ->assertSee('Finland')
            ->assertSee('Indonesia');
    }

    public function test_user_can_filter_scholarships_by_the_scholarship_country(): void
    {
        $user = User::factory()->create();
        $japan = $this->createScholarship([
            'name' => 'Japan Grant',
            'study_countries' => ['Japan'],
        ]);
        $this->createScholarship([
            'name' => 'Indonesia Grant',
            'study_countries' => ['Indonesia'],
        ]);

        $this->actingAs($user)
            ->get(route('scholarships.index', ['countries' => ['Japan']]))
            ->assertOk()
            ->assertSee($japan->name)
            ->assertSee('Country: Japan')
            ->assertDontSee('Indonesia Grant');
    }

    public function test_country_picker_lists_countries_without_scholarship_location_data(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('scholarships.index'))
            ->assertOk()
            ->assertSee('Albania')
            ->assertSee('United States');
    }

    public function test_closing_soon_scholarships_are_shown_at_the_top_of_the_list(): void
    {
        $user = User::factory()->create();
        $row = [
            'provider' => 'Test Foundation',
            'level' => 'S2',
            'scholarship_type' => 'full',
            'is_abroad' => false,
            'official_url' => 'https://example.org/apply',
            'last_verified' => today(),
            'year' => 2026,
            'is_active' => true,
        ];
        Scholarship::forceCreate($row + ['name' => 'Closing Soon Award', 'deadline' => today()->addDays(5)]);
        Scholarship::forceCreate($row + ['name' => 'Past Award', 'deadline' => today()->subDay()]);

        $this->actingAs($user)
            ->get(route('scholarships.index'))
            ->assertOk()
            ->assertSeeInOrder(['Closing soon', 'Closing Soon Award', 'All scholarships'])
            ->assertSee('https://example.org/apply', false)
            ->assertDontSee('Past Award');
    }

    public function test_user_only_sees_scholarships_that_are_active_and_open(): void
    {
        $user = User::factory()->create();
        $this->createScholarship([
            'name' => 'Currently Open',
            'open_date' => today(),
            'deadline' => today(),
        ]);
        $this->createScholarship([
            'name' => 'Inactive Grant',
            'is_active' => false,
        ]);
        $this->createScholarship([
            'name' => 'Closed Grant',
            'deadline' => today()->subDay(),
        ]);
        $this->createScholarship([
            'name' => 'Not Yet Open Grant',
            'open_date' => today()->addDay(),
        ]);

        $this->actingAs($user)
            ->get(route('scholarships.index'))
            ->assertOk()
            ->assertSee('Currently Open')
            ->assertDontSee('Inactive Grant')
            ->assertDontSee('Closed Grant')
            ->assertDontSee('Not Yet Open Grant');
    }

    public function test_any_country_scholarships_match_every_country_and_location_filter(): void
    {
        $user = User::factory()->create();
        $this->createScholarship(['name' => 'Anywhere Grant', 'study_countries' => null]);
        $this->createScholarship(['name' => 'Canada Grant', 'study_countries' => ['Canada']]);

        $this->actingAs($user)->get(route('scholarships.index', ['countries' => ['Japan']]))
            ->assertSee('Anywhere Grant')->assertDontSee('Canada Grant');
        $this->actingAs($user)->get(route('scholarships.index', ['location' => 'domestic']))
            ->assertSee('Anywhere Grant')->assertDontSee('Canada Grant');
        $this->actingAs($user)->get(route('scholarships.index', ['location' => 'abroad']))
            ->assertSee('Anywhere Grant')->assertSee('Canada Grant');
    }

    public function test_user_can_view_scholarship_detail(): void
    {
        $user = User::factory()->create();
        $scholarship = $this->createScholarship([
            'name' => 'Merit Award',
            'study_countries' => ['Indonesia'],
        ]);

        $this->actingAs($user)
            ->get(route('scholarships.show', $scholarship))
            ->assertOk()
            ->assertSee('Merit Award')
            ->assertSee('Country: Indonesia')
            ->assertSee('Back to scholarship list')
            ->assertSee('How your profile matches')
            ->assertSee('Application Document Checklist')
            ->assertSee('Track My Application')
            ->assertSee('Save to tracker')
            ->assertSee('Visit official website')
            ->assertSee('https://example.org/apply', false);
    }

    public function test_best_match_orders_by_match_percentage_then_eligibility(): void
    {
        $user = User::factory()->create();
        $profile = $user->profile()->create(['gpa' => 3.5]);
        $profile->studyPlan()->create(['preferred_countries' => ['Indonesia']]);

        $this->createScholarship(['name' => 'Gap Grant', 'min_gpa' => 3.9, 'deadline' => today()->addDays(2)]);
        $this->createScholarship(['name' => 'Abroad Grant', 'min_gpa' => 3.0, 'study_countries' => ['Japan'], 'deadline' => today()->addDays(3)]);
        $this->createScholarship(['name' => 'Home Grant', 'min_gpa' => 3.0, 'study_countries' => ['Indonesia'], 'deadline' => today()->addDays(30)]);

        // filtered=1: the full list (as after "Clear filters"), so the preference filter does not hide Abroad.
        $this->actingAs($user)
            ->get(route('scholarships.index', ['filtered' => 1]))
            ->assertOk()
            // Home and Gap (any country) both fit 100%; Home is eligible so it leads. Abroad fits 0%.
            ->assertSeeInOrder(['Home Grant', 'Gap Grant', 'Abroad Grant'])
            ->assertSee('You may be eligible')
            ->assertSee('Not a match yet')
            ->assertSee('with your preferences')
            ->assertSee('100% match')                 // Home Grant: in Indonesia, as preferred
            ->assertSee('0% match')                   // Abroad Grant
            ->assertDontSee('conic-gradient', false)  // the big ring is gone
            ->assertSee('Best match: highest match with your preferences first.')
            ->assertSee('GPA 3.50, required 3.90.');
    }

    public function test_cards_say_what_to_add_when_profile_data_is_missing(): void
    {
        $user = User::factory()->create();
        $user->profile()->create(['major' => 'Informatika']);
        $this->createScholarship(['name' => 'IELTS Grant', 'language_tests' => [['test' => 'IELTS', 'min_score' => 6.5]]]);

        $this->actingAs($user)
            ->get(route('scholarships.index'))
            ->assertOk()
            ->assertSee('Add your details to check')
            ->assertSee('Add your IELTS score to check this rule.');
    }

    public function test_cards_flag_written_rules_and_count_documents(): void
    {
        $user = User::factory()->create();
        $user->profile()->create(['gpa' => 3.5]);
        $this->createScholarship([
            'name' => 'Paper Grant',
            'other_requirements' => 'Not receiving another scholarship.',
            'required_documents' => ['Transcript', 'KTP', 'Essay'],
        ]);

        $this->actingAs($user)
            ->get(route('scholarships.index'))
            ->assertOk()
            ->assertSee('Other written requirements we cannot check for you.')
            ->assertSee('3 documents to prepare');
    }

    public function test_user_can_sort_by_deadline_or_name(): void
    {
        $user = User::factory()->create();
        $user->profile()->create(['gpa' => 3.5]);
        $this->createScholarship(['name' => 'Beta', 'min_gpa' => 3.0, 'deadline' => today()->addDays(30)]);
        $this->createScholarship(['name' => 'Alpha', 'min_gpa' => 3.9, 'deadline' => today()->addDays(10)]);

        $this->actingAs($user)->get(route('scholarships.index'))->assertSeeInOrder(['Beta', 'Alpha']);
        $this->actingAs($user)->get(route('scholarships.index', ['sort' => 'deadline']))->assertSeeInOrder(['Alpha', 'Beta']);
        $this->actingAs($user)->get(route('scholarships.index', ['sort' => 'name']))->assertSeeInOrder(['Alpha', 'Beta']);
        $this->actingAs($user)->get(route('scholarships.index', ['sort' => 'random']))->assertSessionHasErrors('sort');
    }

    public function test_users_without_a_profile_are_invited_to_complete_it(): void
    {
        $user = User::factory()->create();
        $this->createScholarship(['name' => 'Any Grant']);

        $this->actingAs($user)
            ->get(route('scholarships.index'))
            ->assertOk()
            ->assertSee('Complete your profile')
            ->assertDontSee('with your preferences');
    }

    private function createScholarship(array $attributes = []): Scholarship
    {
        return Scholarship::forceCreate($attributes + [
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

    public function test_search_ignores_case_and_treats_wildcards_literally(): void
    {
        $user = User::factory()->create();
        $base = [
            'provider' => 'Lembaga Pengelola Dana Pendidikan', 'level' => 'S2', 'scholarship_type' => 'full',
            'official_url' => 'https://example.org/apply', 'last_verified' => today(),
            'year' => 2026, 'is_active' => true, 'deadline' => today()->addDays(20),
        ];
        Scholarship::forceCreate($base + ['name' => 'LPDP Reguler']);
        Scholarship::forceCreate(['name' => 'Other Award', 'provider' => 'Someone Else'] + $base);

        // The "Closing soon" box lists every open scholarship, so check the results themselves.
        $names = fn ($results) => collect($results->items())->map(fn ($row) => $row['scholarship']->name)->all();

        $this->actingAs($user)->get('/scholarships?search=lpdp')
            ->assertOk()
            ->assertViewHas('results', fn ($results) => $names($results) === ['LPDP Reguler']);

        $this->actingAs($user)->get('/scholarships?search=pengelola')
            ->assertViewHas('results', fn ($results) => $names($results) === ['LPDP Reguler']);

        $this->actingAs($user)->get('/scholarships?search=%25')
            ->assertViewHas('results', fn ($results) => $names($results) === []);
    }

    public function test_where_you_want_to_study_starts_from_the_students_preferred_locations(): void
    {
        $user = User::factory()->create();
        $user->profile()->create([])->studyPlan()->create(['preferred_countries' => ['Europe']]);

        $this->createScholarship(['name' => 'UK Grant', 'study_countries' => ['United Kingdom'], 'deadline' => today()->addDays(10)]);
        $this->createScholarship(['name' => 'Japan Grant', 'study_countries' => ['Japan'], 'deadline' => today()->addDays(10)]);
        $this->createScholarship(['name' => 'Anywhere Grant', 'deadline' => today()->addDays(10)]);

        $this->actingAs($user)->get(route('scholarships.index'))
            ->assertOk()
            ->assertViewHas('selectedRegions', ['Europe'])
            ->assertViewHas('regionsFromProfile', true)
            ->assertSee('Picked from your study preferences')
            // "Any country" scholarships fit every location.
            ->assertViewHas('results', fn ($results) => $this->names($results) === ['Anywhere Grant', 'UK Grant']);
    }

    public function test_the_students_own_region_choice_and_clearing_replace_their_preferences(): void
    {
        $user = User::factory()->create();
        $user->profile()->create([])->studyPlan()->create(['preferred_countries' => ['Europe']]);

        $this->createScholarship(['name' => 'UK Grant', 'study_countries' => ['United Kingdom'], 'deadline' => today()->addDays(10)]);
        $this->createScholarship(['name' => 'Japan Grant', 'study_countries' => ['Japan'], 'deadline' => today()->addDays(10)]);
        $this->createScholarship(['name' => 'Home Grant', 'study_countries' => ['Indonesia'], 'deadline' => today()->addDays(10)]);

        $this->actingAs($user)->get(route('scholarships.index', ['filtered' => 1, 'regions' => ['Asia (outside Indonesia)']]))
            ->assertOk()
            ->assertViewHas('regionsFromProfile', false)
            ->assertViewHas('results', fn ($results) => $this->names($results) === ['Japan Grant']);

        // All boxes unticked (the form still sends filtered=1): every scholarship is shown.
        $this->get(route('scholarships.index', ['filtered' => 1]))
            ->assertOk()
            ->assertViewHas('selectedRegions', [])
            ->assertViewHas('results', fn ($results) => $this->names($results) === ['Home Grant', 'Japan Grant', 'UK Grant']);
    }

    public function test_preferences_do_not_filter_the_saved_list_or_open_to_anywhere_students(): void
    {
        $user = User::factory()->create();
        $plan = $user->profile()->create([])->studyPlan()->create(['preferred_countries' => ['Europe']]);
        $japan = $this->createScholarship(['name' => 'Japan Grant', 'study_countries' => ['Japan'], 'deadline' => today()->addDays(10)]);
        $user->savedScholarships()->create(['scholarship_id' => $japan->id]);

        $this->actingAs($user)->get(route('scholarships.index', ['view' => 'saved']))
            ->assertOk()
            ->assertViewHas('results', fn ($results) => $this->names($results) === ['Japan Grant']);

        $plan->update(['preferred_countries' => ['Europe', 'Open to anywhere']]);
        $this->actingAs($user->fresh())->get(route('scholarships.index'))
            ->assertOk()
            ->assertViewHas('selectedRegions', [])
            ->assertViewHas('results', fn ($results) => $this->names($results) === ['Japan Grant']);
    }

    public function test_cards_show_whether_funding_is_full_or_partial(): void
    {
        $user = User::factory()->create();
        $this->createScholarship(['name' => 'Partial Grant', 'scholarship_type' => 'partial', 'deadline' => today()->addDays(10)]);

        $this->actingAs($user)->get(route('scholarships.index'))
            ->assertOk()
            ->assertSee('Partial funding');
    }

    /** @return list<string> result names, sorted */
    private function names($results): array
    {
        $names = collect($results->items())->map(fn ($item) => $item['scholarship']->name)->all();
        sort($names);

        return $names;
    }
}
