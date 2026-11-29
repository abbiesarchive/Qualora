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
            'is_abroad' => false,
            'deadline' => null,
        ]);
        $this->createScholarship([
            'name' => 'Abroad Grant',
            'is_abroad' => true,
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
            'level' => 'S1',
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

    public function test_user_can_view_scholarship_detail(): void
    {
        $user = User::factory()->create();
        $scholarship = $this->createScholarship(['name' => 'Merit Award']);

        $this->actingAs($user)
            ->get(route('scholarships.show', $scholarship))
            ->assertOk()
            ->assertSee('Merit Award')
            ->assertSee('Back to scholarship list')
            ->assertSee('How your profile matches')
            ->assertSee('Application Document Checklist')
            ->assertSee('Track My Application')
            ->assertSee('Save to tracker')
            ->assertSee('Visit official website')
            ->assertSee('https://example.org/apply', false);
    }

    private function createScholarship(array $attributes = []): Scholarship
    {
        return Scholarship::forceCreate($attributes + [
            'name' => 'Test Scholarship '.uniqid(),
            'provider' => 'Test Foundation',
            'level' => 'S1',
            'scholarship_type' => 'full',
            'official_url' => 'https://example.org/apply',
            'last_verified' => today(),
            'year' => 2026,
            'is_active' => true,
        ]);
    }
}
