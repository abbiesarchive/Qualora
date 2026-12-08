<?php

namespace Tests\Feature;

use App\Models\Scholarship;
use App\Models\User;
use App\Models\UserApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_user_without_profile_sees_empty_states(): void
    {
        $user = User::factory()->create(['name' => 'Bee Tan']);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Welcome, Bee.')
            ->assertSee('0%')
            ->assertSee('filled in')
            ->assertSee('Add my details')
            ->assertDontSee('Saved scholarships');
    }

    public function test_dashboard_does_not_show_closing_soon_scholarships(): void
    {
        $user = User::factory()->create();
        $row = [
            'provider' => 'Test Foundation', 'level' => 'S2', 'scholarship_type' => 'full',
            'is_abroad' => false, 'official_url' => 'https://example.org/apply',
            'last_verified' => today(), 'year' => 2026, 'is_active' => true,
        ];
        Scholarship::forceCreate($row + ['name' => 'Open One', 'deadline' => today()->addDays(5)]);
        Scholarship::forceCreate($row + ['name' => 'Past One', 'deadline' => today()->subDay()]);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Closing soon')
            ->assertDontSee('Open One')
            ->assertDontSee('Past One');
    }

    public function test_dashboard_shows_total_accepted_and_rejected_application_counts(): void
    {
        $user = User::factory()->create();
        $base = [
            'provider' => 'Test Foundation',
            'level' => 'S2',
            'official_url' => 'https://example.org/apply',
            'year' => 2026,
            'is_active' => true,
            'last_verified' => today(),
        ];

        foreach (['submitted', 'accepted', 'rejected', 'rejected'] as $index => $status) {
            $scholarship = Scholarship::forceCreate($base + ['name' => "Application {$index}"]);
            UserApplication::create([
                'user_id' => $user->id,
                'scholarship_id' => $scholarship->id,
                'status' => $status,
                'applied_at' => today(),
            ]);
        }

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Total applications')
            ->assertSee('Accepted')
            ->assertSee('Not selected')
            ->assertViewHas('applicationCounts', [
                'total' => 4,
                'accepted' => 1,
                'rejected' => 2,
            ]);
    }

    private function openScholarship(array $attrs): Scholarship
    {
        return Scholarship::forceCreate($attrs + [
            'provider' => 'Test Foundation', 'level' => 'S2', 'scholarship_type' => 'full',
            'official_url' => 'https://example.org/apply', 'last_verified' => today(),
            'year' => 2026, 'is_active' => true, 'deadline' => today()->addDays(20),
        ]);
    }

    public function test_dashboard_shows_top_matches_without_not_eligible_ones(): void
    {
        $user = User::factory()->create();
        $user->profile()->create(['gpa' => 3.2, 'target_degree' => 'S2']);

        $this->openScholarship(['name' => 'Fits Well', 'min_gpa' => 3.0]);
        $this->openScholarship(['name' => 'Near Miss', 'min_gpa' => 3.3]);
        $this->openScholarship(['name' => 'Far Away', 'min_gpa' => 3.9]);
        $this->openScholarship(['name' => 'Already Closed', 'min_gpa' => 3.0, 'deadline' => today()->subDay()]);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Your top matches')
            ->assertSeeInOrder(['Fits Well', 'You may be eligible', 'Near Miss', 'GPA 3.20, required 3.30.', 'Almost there'])
            ->assertDontSee('Far Away')
            ->assertDontSee('Already Closed');
    }

    public function test_dashboard_asks_for_a_profile_before_showing_matches(): void
    {
        $user = User::factory()->create();
        $this->openScholarship(['name' => 'Fits Well']);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Add a few details to your profile')
            ->assertDontSee('Fits Well');
    }
}
