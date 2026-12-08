<?php

namespace Tests\Feature;

use App\Mail\ApplicationTrackedMail;
use App\Models\Scholarship;
use App\Models\User;
use App\Models\UserApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class UserApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_applications_tracker_is_part_of_the_dashboard_and_old_page_is_removed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/my-applications')
            ->assertNotFound();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Application Tracker')
            ->assertDontSee('My Applications');
    }

    public function test_dashboard_lists_all_tracked_applications(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 5; $i++) {
            $scholarship = Scholarship::forceCreate([
                'name' => "Tracked Scholarship {$i}",
                'provider' => 'Test Provider',
                'level' => 'S2',
                'official_url' => 'https://example.org',
                'study_countries' => $i === 1 ? ['Japan'] : null,
                'year' => 2026,
                'is_active' => true,
                'last_verified' => today(),
            ]);

            UserApplication::create([
                'user_id' => $user->id,
                'scholarship_id' => $scholarship->id,
                'status' => 'submitted',
                'applied_at' => today(),
            ]);
        }

        $response = $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Country')
            ->assertSee('Japan');

        for ($i = 1; $i <= 5; $i++) {
            $response->assertSee("Tracked Scholarship {$i}");
        }
    }

    public function test_user_can_track_a_scholarship_application(): void
    {
        $user = User::factory()->create();
        $scholarship = Scholarship::forceCreate([
            'name' => 'Test Tracker Scholarship',
            'provider' => 'Test Provider',
            'level' => 'S2',
            'official_url' => 'https://example.org',
            'year' => 2026,
            'is_active' => true,
            'last_verified' => today(),
        ]);

        $response = $this->actingAs($user)->post(route('applications.store', $scholarship), [
            'status' => 'submitted',
            'applied_at' => today()->format('Y-m-d'),
            'registration_number' => 'REG-12345',
            'notes' => 'Applied on portal successfully',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('user_applications', [
            'user_id' => $user->id,
            'scholarship_id' => $scholarship->id,
            'status' => 'submitted',
            'registration_number' => 'REG-12345',
        ]);
    }

    public function test_user_can_update_tracked_application_status(): void
    {
        $user = User::factory()->create();
        $scholarship = Scholarship::forceCreate([
            'name' => 'Status Test Scholarship',
            'provider' => 'Test Provider',
            'level' => 'S2',
            'official_url' => 'https://example.org',
            'year' => 2026,
            'is_active' => true,
            'last_verified' => today(),
        ]);

        $application = UserApplication::create([
            'user_id' => $user->id,
            'scholarship_id' => $scholarship->id,
            'status' => 'submitted',
            'applied_at' => today(),
        ]);

        $this->actingAs($user)->patch(route('applications.update', $application), [
            'status' => 'interview',
            'registration_number' => 'REG-12345',
            'notes' => 'Interview scheduled next Monday',
        ])->assertRedirect();

        $this->assertDatabaseHas('user_applications', [
            'id' => $application->id,
            'status' => 'interview',
            'notes' => 'Interview scheduled next Monday',
        ]);
    }

    public function test_user_can_delete_tracked_application(): void
    {
        $user = User::factory()->create();
        $scholarship = Scholarship::forceCreate([
            'name' => 'Delete Test Scholarship',
            'provider' => 'Test Provider',
            'level' => 'S2',
            'official_url' => 'https://example.org',
            'year' => 2026,
            'is_active' => true,
            'last_verified' => today(),
        ]);

        $application = UserApplication::create([
            'user_id' => $user->id,
            'scholarship_id' => $scholarship->id,
            'status' => 'submitted',
            'applied_at' => today(),
        ]);

        $this->actingAs($user)->delete(route('applications.destroy', $application))
            ->assertRedirect();

        $this->assertDatabaseMissing('user_applications', [
            'id' => $application->id,
        ]);
    }

    public function test_tracking_an_application_sends_confirmation_email_with_uri_links(): void
    {
        Mail::fake();

        $user = User::factory()->create();
        $scholarship = Scholarship::forceCreate([
            'name' => 'Mail Test Scholarship',
            'provider' => 'Mail Foundation',
            'level' => 'S2',
            'official_url' => 'https://example.org/official',
            'deadline' => today()->addDays(20),
            'announcement_date' => today()->addDays(40),
            'year' => 2026,
            'is_active' => true,
            'last_verified' => today(),
        ]);

        $this->actingAs($user)->post(route('applications.store', $scholarship), [
            'status' => 'submitted',
            'applied_at' => today()->format('Y-m-d'),
            'registration_number' => 'REG-MAIL-01',
            'notes' => 'Submitted documents via official portal',
        ])->assertRedirect();

        Mail::assertSent(ApplicationTrackedMail::class, function (ApplicationTrackedMail $mail) use ($user, $scholarship): bool {
            $mail->assertTo($user->email);
            $mail->assertSeeInHtml($scholarship->name);
            $mail->assertSeeInHtml('REG-MAIL-01');
            $mail->assertSeeInHtml(route('scholarships.show', $scholarship));
            $mail->assertSeeInHtml(route('dashboard'));
            $mail->assertSeeInHtml('https://example.org/official');

            return $mail->isStatusUpdate === false;
        });
    }

    public function test_updating_application_status_sends_status_update_email_only_when_status_changes(): void
    {
        Mail::fake();

        $user = User::factory()->create();
        $scholarship = Scholarship::forceCreate([
            'name' => 'Status Update Mail Scholarship',
            'provider' => 'Mail Foundation',
            'level' => 'S2',
            'official_url' => 'https://example.org/official',
            'year' => 2026,
            'is_active' => true,
            'last_verified' => today(),
        ]);

        $application = UserApplication::create([
            'user_id' => $user->id,
            'scholarship_id' => $scholarship->id,
            'status' => 'submitted',
            'applied_at' => today(),
        ]);

        // Updating notes only without changing status should not re-send email.
        $this->actingAs($user)->patch(route('applications.update', $application), [
            'status' => 'submitted',
            'notes' => 'Added a reminder note',
        ])->assertRedirect();

        Mail::assertNothingSent();

        // Changing status sends the status update Mailable.
        $this->actingAs($user)->patch(route('applications.update', $application), [
            'status' => 'interview',
            'notes' => 'Interview next week',
        ])->assertRedirect();

        Mail::assertSent(ApplicationTrackedMail::class, function (ApplicationTrackedMail $mail) use ($user): bool {
            $mail->assertTo($user->email);
            $mail->assertSeeInHtml('Interview stage');

            return $mail->isStatusUpdate === true;
        });
    }

    public function test_a_broken_mail_server_never_stops_tracking_an_application(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP server unreachable'));

        $user = User::factory()->create();
        $scholarship = Scholarship::forceCreate([
            'name' => 'Mail Down Scholarship', 'provider' => 'Mail Foundation', 'level' => 'S2',
            'official_url' => 'https://example.org/official', 'year' => 2026, 'is_active' => true, 'last_verified' => today(),
        ]);

        $this->actingAs($user)->post(route('applications.store', $scholarship), [
            'status' => 'submitted',
            'applied_at' => today()->format('Y-m-d'),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('user_applications', ['user_id' => $user->id, 'scholarship_id' => $scholarship->id]);
    }

    public function test_application_date_cannot_be_in_the_future(): void
    {
        $user = User::factory()->create();
        $scholarship = Scholarship::forceCreate([
            'name' => 'Future Date Test', 'provider' => 'Test Foundation', 'level' => 'S2',
            'official_url' => 'https://example.org/apply', 'last_verified' => today(),
            'year' => 2026, 'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post(route('applications.store', $scholarship), [
                'status' => 'submitted',
                'applied_at' => today()->addDays(3)->toDateString(),
            ])
            ->assertSessionHasErrors('applied_at');

        $this->assertDatabaseCount('user_applications', 0);
    }
}
