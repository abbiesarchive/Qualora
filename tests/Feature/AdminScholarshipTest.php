<?php

namespace Tests\Feature;

use App\Models\Scholarship;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminScholarshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_user_can_sign_in_and_is_redirected_to_scholarships(): void
    {
        $this->seed(AdminUserSeeder::class);

        $this->post('/login', [
            'email' => 'admin01@gmail.com',
            'password' => 'admin001',
        ])->assertRedirect(route('admin.scholarships.index'));

        $this->get(route('admin.scholarships.index'))
            ->assertOk()
            ->assertSee('Scholarships')
            ->assertSee('Add scholarship')
            ->assertDontSee('Dashboard');
    }

    public function test_non_admin_cannot_access_admin_scholarships(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.scholarships.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_update_view_and_delete_scholarship(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);

        $this->get(route('admin.scholarships.create'))
            ->assertOk()
            ->assertSee('Add scholarship')
            ->assertSee('Official URL')
            ->assertSee('Where can the scholarship be used?')
            ->assertSee('Afghanistan')
            ->assertSee('Japan')
            ->assertSee('Zimbabwe')
            ->assertDontSee('Country of study');

        $this->post(route('admin.scholarships.store'), $this->validScholarship([
            'name' => 'Admin Added Grant',
            'study_countries' => ['Japan'],
            'majors' => 'Informatics, Computer Science',
            'required_documents' => "Transcript\nStudent ID",
        ]))->assertRedirect();

        $scholarship = Scholarship::where('name', 'Admin Added Grant')->firstOrFail();
        $this->assertSame(['Japan'], $scholarship->study_countries);
        $this->assertTrue($scholarship->is_abroad);
        $this->assertSame(['Informatics', 'Computer Science'], $scholarship->majors);
        $this->assertSame(['Transcript', 'Student ID'], $scholarship->required_documents);

        $this->get(route('admin.scholarships.index'))
            ->assertOk()
            ->assertSee('Scholarship location')
            ->assertSee('Japan');

        $this->get(route('admin.scholarships.show', $scholarship))
            ->assertOk()
            ->assertSee('Admin Added Grant')
            ->assertSee('Example Foundation')
            ->assertSee('Where it can be used')
            ->assertDontSee('Country of study')
            ->assertSee('Japan');

        $this->get(route('admin.scholarships.edit', $scholarship))
            ->assertOk()
            ->assertSee('Save changes')
            ->assertSee('Admin Added Grant');

        $this->put(route('admin.scholarships.update', $scholarship), $this->validScholarship([
            'name' => 'Admin Updated Grant',
            'study_countries' => ['Japan'],
        ]))->assertRedirect(route('admin.scholarships.show', $scholarship));

        $this->assertDatabaseHas('scholarships', ['id' => $scholarship->id, 'name' => 'Admin Updated Grant']);

        $this->delete(route('admin.scholarships.destroy', $scholarship))
            ->assertRedirect(route('admin.scholarships.index'));

        $this->assertDatabaseMissing('scholarships', ['id' => $scholarship->id]);
    }

    public function test_scholarship_create_validation_prevents_duplicate_name_in_same_year(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);

        Scholarship::forceCreate($this->validScholarship(['name' => 'Existing Grant']));

        $this->from(route('admin.scholarships.create'))
            ->post(route('admin.scholarships.store'), $this->validScholarship(['name' => 'Existing Grant']))
            ->assertSessionHasErrors(['name' => 'A scholarship with this name is already saved for this year. Edit that one instead, untick this row, or change the year for a new intake.']);
    }

    public function test_admin_can_set_match_fields(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)->post(route('admin.scholarships.store'), $this->validScholarship([
            'min_age' => '18',
            'study_field_categories' => ['Engineering'],
            'study_countries' => ['Japan'],
            'announcement_date' => today()->addMonth()->toDateString(),
        ]))->assertRedirect();

        $s = Scholarship::where('name', 'Test Grant')->sole();
        $this->assertSame(18, $s->min_age);
        $this->assertSame(['Engineering'], $s->study_field_categories);
        $this->assertSame(['Japan'], $s->study_countries);
        $this->assertTrue($s->is_abroad);
        $this->assertNotNull($s->announcement_date);

        $this->actingAs($admin)
            ->post(route('admin.scholarships.store'), $this->validScholarship(['name' => 'Bad', 'study_field_categories' => ['Astrology']]))
            ->assertSessionHasErrors('study_field_categories.0');
    }

    public function test_admin_cannot_save_a_country_outside_the_country_list(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)
            ->from(route('admin.scholarships.create'))
            ->post(route('admin.scholarships.store'), $this->validScholarship([
                'study_countries' => ['Atlantis'],
            ]))
            ->assertSessionHasErrors('study_countries.0');

        $this->assertDatabaseMissing('scholarships', ['name' => 'Test Grant']);
    }

    public function test_admin_must_choose_a_scholarship_location(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)
            ->from(route('admin.scholarships.create'))
            ->post(route('admin.scholarships.store'), $this->validScholarship([
                'study_countries' => [],
            ]))
            ->assertSessionHasErrors('study_countries');

        $this->assertDatabaseMissing('scholarships', ['name' => 'Test Grant']);
    }

    public function test_indonesia_is_saved_as_a_domestic_scholarship_location(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)
            ->post(route('admin.scholarships.store'), $this->validScholarship())
            ->assertRedirect();

        $scholarship = Scholarship::where('name', 'Test Grant')->sole();
        $this->assertFalse($scholarship->is_abroad);
    }

    public function test_admin_can_save_several_countries_and_fields_or_any_country(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);

        $this->post(route('admin.scholarships.store'), $this->validScholarship([
            'name' => 'Multi Grant',
            'study_countries' => ['Germany', 'Indonesia', 'Germany'],
            'study_field_categories' => ['Engineering', 'Education'],
        ]))->assertSessionHasNoErrors();
        $multi = Scholarship::where('name', 'Multi Grant')->sole();
        $this->assertSame(['Germany', 'Indonesia'], $multi->study_countries);
        $this->assertSame(['Engineering', 'Education'], $multi->study_field_categories);
        $this->assertTrue($multi->is_abroad);

        // "Any country" wins even if countries were picked before the box was ticked.
        $this->post(route('admin.scholarships.store'), $this->validScholarship([
            'name' => 'Anywhere Grant', 'any_country' => '1', 'study_countries' => ['Japan'],
        ]))->assertSessionHasNoErrors();
        $anywhere = Scholarship::where('name', 'Anywhere Grant')->sole();
        $this->assertNull($anywhere->study_countries);
        $this->assertTrue($anywhere->anyCountry());

        $this->get(route('admin.scholarships.show', $anywhere))->assertSee('Any country (student chooses)');
    }

    public function test_choosing_no_country_and_not_any_country_explains_what_to_do(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)
            ->post(route('admin.scholarships.store'), $this->validScholarship(['study_countries' => []]))
            ->assertSessionHasErrors(['study_countries' => 'Pick at least one country, or tick "Any country".']);
    }

    public function test_admin_saves_several_accepted_language_tests_and_each_needs_a_minimum(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);

        $this->post(route('admin.scholarships.store'), $this->validScholarship([
            'name' => 'Test Score Grant',
            'language_tests' => [
                ['test' => 'IELTS', 'min_score' => '6.5'],
                ['test' => 'TOEFL iBT', 'min_score' => '80'],
                ['test' => '', 'min_score' => ''],
            ],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(
            [['test' => 'IELTS', 'min_score' => 6.5], ['test' => 'TOEFL iBT', 'min_score' => 80]],
            Scholarship::where('name', 'Test Score Grant')->sole()->language_tests,
        );

        $this->post(route('admin.scholarships.store'), $this->validScholarship([
            'name' => 'Missing Score Grant',
            'language_tests' => [['test' => 'IELTS', 'min_score' => '']],
        ]))->assertSessionHasErrors(['language_tests.0.min_score' => 'Add the minimum score for this test.']);
    }

    private function validScholarship(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Test Grant',
            'provider' => 'Example Foundation',
            'scholarship_type' => 'full',
            'study_countries' => ['Indonesia'],
            'official_url' => 'https://example.org/apply',
            'last_verified' => today()->toDateString(),
            'year' => today()->year,
            'is_active' => '1',
        ], $overrides);
    }
}
