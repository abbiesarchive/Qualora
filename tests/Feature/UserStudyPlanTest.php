<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserStudyPlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_view_and_update_their_single_study_plan(): void
    {
        $user = User::factory()->create();
        $profile = $user->profile()->create([]);

        $this->actingAs($user)
            ->post('/profile/study-plan', [
                'study_field_categories' => ['Engineering', 'Technology & Computing'],
                'preferred_countries' => ['Europe', 'Oceania'],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $studyPlanId = $profile->studyPlan()->value('user_study_plans_id');

        $plan = $profile->studyPlan()->firstOrFail();
        $this->assertSame($studyPlanId, $plan->getKey());
        $this->assertSame(['Engineering', 'Technology & Computing'], $plan->study_field_categories);
        $this->assertSame(['Europe', 'Oceania'], $plan->preferred_countries);

        $this->get('/profile')
            ->assertOk()
            ->assertSee('What are you looking for?')
            ->assertSee('Engineering')
            ->assertSee('Europe')
            ->assertDontSee('Delete Study Plan');

        $this->patch("/profile/study-plan/{$studyPlanId}", [
            'study_field_categories' => ['Technology & Computing'],
            'preferred_countries' => ['Asia (outside Indonesia)'],
            'profile_id' => $profile->id + 1,
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertDatabaseCount('user_study_plans', 1);
        $plan->refresh();
        $this->assertSame($profile->id, $plan->profile_id);
        $this->assertSame(['Technology & Computing'], $plan->study_field_categories);
        $this->assertSame(['Asia (outside Indonesia)'], $plan->preferred_countries);

        $this->post('/profile/study-plan', [
            'study_field_categories' => ['Education'],
        ])
            ->assertRedirect('/profile')
            ->assertSessionHas('status', 'study-plan-already-exists');

        $this->assertDatabaseCount('user_study_plans', 1);
        $this->assertSame(['Technology & Computing'], $plan->refresh()->study_field_categories);

        $this->delete("/profile/study-plan/{$studyPlanId}")
            ->assertRedirect('/profile');

        $this->assertDatabaseMissing('user_study_plans', [
            'user_study_plans_id' => $studyPlanId,
        ]);
    }

    public function test_user_cannot_view_update_or_delete_another_users_study_plan(): void
    {
        $owner = User::factory()->create();
        $ownerProfile = $owner->profile()->create([]);
        $ownerPlan = $ownerProfile->studyPlan()->create([
            'study_field_categories' => ['Business & Economics'],
        ]);

        $otherUser = User::factory()->create();
        $otherProfile = $otherUser->profile()->create([]);

        $this->actingAs($otherUser)
            ->get('/profile')
            ->assertOk()
            ->assertViewHas('studyPlan', fn ($plan) => $plan === null);

        $this->post('/profile/study-plan', [
            'study_field_categories' => ['Health & Medicine'],
            'profile_id' => $ownerProfile->id,
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->patch("/profile/study-plan/{$ownerPlan->getKey()}", [
            'study_field_categories' => ['Other'],
        ])->assertNotFound();

        $this->delete("/profile/study-plan/{$ownerPlan->getKey()}")->assertNotFound();

        $this->assertSame(['Business & Economics'], $ownerPlan->refresh()->study_field_categories);
        $this->assertSame(['Health & Medicine'], $otherProfile->studyPlan()->firstOrFail()->study_field_categories);
    }

    public function test_guest_cannot_access_study_plan_operations(): void
    {
        $this->get('/profile')->assertRedirect('/login');
        $this->post('/profile/study-plan')->assertRedirect('/login');
        $this->patch('/profile/study-plan/any-id')->assertRedirect('/login');
        $this->delete('/profile/study-plan/any-id')->assertRedirect('/login');
    }

    public function test_user_can_create_a_study_plan_when_their_profile_does_not_exist_yet(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/profile/study-plan', [])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertDatabaseHas('profiles', [
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseHas('user_study_plans', [
            'profile_id' => $user->profile()->value('id'),
        ]);
    }

    public function test_study_plan_rejects_values_outside_the_dropdown_options(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/profile/study-plan', [
                'study_field_categories' => ['Engineering', 'Underwater Basket Weaving'],
                'preferred_countries' => ['Atlantis'],
            ])
            ->assertSessionHasErrors(['study_field_categories.1', 'preferred_countries.0']);
    }
}
