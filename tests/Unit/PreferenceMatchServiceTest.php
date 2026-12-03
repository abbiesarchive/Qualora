<?php

namespace Tests\Unit;

use App\Models\Profile;
use App\Models\Scholarship;
use App\Models\ScholarshipStudyRequirement;
use App\Models\UserStudyPlan;
use App\Services\PreferenceMatchService;
use Tests\TestCase;

class PreferenceMatchServiceTest extends TestCase
{
    private PreferenceMatchService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new PreferenceMatchService;
    }

    private function profile(array $plan): Profile
    {
        $p = new Profile;
        $p->setRelation('studyPlan', $plan === [] ? null : new UserStudyPlan($plan));

        return $p;
    }

    /** @param  list<array>  $requirements */
    private function scholarship(array $attrs = [], array $requirements = []): Scholarship
    {
        $s = new Scholarship($attrs + ['name' => 'Test', 'is_active' => true, 'is_abroad' => false]);
        $s->setRelation('studyRequirements', collect(array_map(fn (array $r) => new ScholarshipStudyRequirement($r), $requirements)));

        return $s;
    }

    private function item(array $match, string $preference): ?array
    {
        return collect($match['items'])->firstWhere('preference', $preference);
    }

    public function test_no_preferences_gives_no_percentage(): void
    {
        $this->assertNull($this->service->match($this->profile([]), $this->scholarship())['percent']);
        $this->assertNull($this->service->match(null, $this->scholarship())['percent']);
    }

    public function test_everything_fitting_is_one_hundred_percent(): void
    {
        $profile = $this->profile(['study_field_categories' => ['Engineering'], 'preferred_countries' => ['Europe'], 'preferred_funding' => 'full']);
        $s = $this->scholarship(['is_abroad' => true, 'scholarship_type' => 'full'], [
            ['study_field_category' => 'Engineering', 'study_country' => 'Germany'],
        ]);

        $match = $this->service->match($profile, $s);

        $this->assertSame(100, $match['percent']);
        $this->assertSame(3, $match['total']);
    }

    public function test_partial_fit_is_a_share_of_the_preferences_set(): void
    {
        $profile = $this->profile(['study_field_categories' => ['Engineering'], 'preferred_countries' => ['Indonesia']]);
        $s = $this->scholarship(['is_abroad' => true], [['study_field_category' => 'Engineering', 'study_country' => 'Japan']]);

        $match = $this->service->match($profile, $s);

        $this->assertSame(50, $match['percent']);
        $this->assertTrue($this->item($match, 'field')['fits']);
        $this->assertFalse($this->item($match, 'location')['fits']);
    }

    public function test_a_scholarship_open_to_all_fields_fits_any_field(): void
    {
        $match = $this->service->match($this->profile(['study_field_categories' => ['Education']]), $this->scholarship());

        $this->assertTrue($this->item($match, 'field')['fits']);
    }

    public function test_a_different_field_does_not_fit(): void
    {
        $match = $this->service->match(
            $this->profile(['study_field_categories' => ['Education']]),
            $this->scholarship([], [['study_field_category' => 'Engineering']]),
        );

        $this->assertFalse($this->item($match, 'field')['fits']);
        $this->assertSame(0, $match['percent']);
    }

    public function test_location_uses_the_region_of_the_study_country(): void
    {
        $s = $this->scholarship(['is_abroad' => true], [['study_country' => 'Australia']]);

        $this->assertTrue($this->item($this->service->match($this->profile(['preferred_countries' => ['Oceania']]), $s), 'location')['fits']);
        $this->assertFalse($this->item($this->service->match($this->profile(['preferred_countries' => ['Europe']]), $s), 'location')['fits']);
    }

    public function test_any_country_scholarship_fits_every_location_preference(): void
    {
        foreach ([['Europe'], ['Indonesia'], ['Oceania', 'North America']] as $wanted) {
            $match = $this->service->match($this->profile(['preferred_countries' => $wanted]), $this->scholarship());
            $this->assertTrue($this->item($match, 'location')['fits'], implode(', ', $wanted));
        }
    }

    public function test_a_scholarship_for_several_countries_fits_if_any_is_in_a_preferred_region(): void
    {
        $s = $this->scholarship(['study_countries' => ['Germany', 'Australia']]);

        $this->assertTrue($this->item($this->service->match($this->profile(['preferred_countries' => ['Oceania']]), $s), 'location')['fits']);
        $this->assertFalse($this->item($this->service->match($this->profile(['preferred_countries' => ['North America']]), $s), 'location')['fits']);
        $this->assertFalse($this->item($this->service->match($this->profile(['preferred_countries' => ['Indonesia']]), $s), 'location')['fits']);
    }

    public function test_a_scholarship_for_several_fields_fits_if_any_is_wanted(): void
    {
        $s = $this->scholarship(['study_field_categories' => ['Engineering', 'Education']]);

        $this->assertTrue($this->item($this->service->match($this->profile(['study_field_categories' => ['Education']]), $s), 'field')['fits']);
        $this->assertFalse($this->item($this->service->match($this->profile(['study_field_categories' => ['Health & Medicine']]), $s), 'field')['fits']);
    }

    public function test_open_to_anywhere_fits_every_location(): void
    {
        $match = $this->service->match($this->profile(['preferred_countries' => ['Open to anywhere']]), $this->scholarship(['is_abroad' => false]));

        $this->assertTrue($this->item($match, 'location')['fits']);
    }

    public function test_funding_reads_type_and_seeded_category(): void
    {
        $this->assertSame('full', $this->service->fundingOf($this->scholarship(['scholarship_category' => 'Fully Funded'])));
        $this->assertSame('partial', $this->service->fundingOf($this->scholarship(['scholarship_type' => 'partial'])));
        $this->assertNull($this->service->fundingOf($this->scholarship(['scholarship_type' => 'Government'])));
    }

    public function test_funding_not_stated_is_left_out_not_counted_against(): void
    {
        $profile = $this->profile(['preferred_funding' => 'full', 'preferred_countries' => ['Indonesia']]);

        $match = $this->service->match($profile, $this->scholarship(['study_countries' => ['Indonesia']]));

        $this->assertNull($this->item($match, 'funding')['fits']);
        $this->assertSame(1, $match['total']);
        $this->assertSame(100, $match['percent']);
    }

    public function test_any_one_of_several_picks_is_enough_to_fit(): void
    {
        $australia = $this->scholarship(['is_abroad' => true], [['study_field_category' => 'Engineering', 'study_country' => 'Australia']]);
        $profile = $this->profile([
            'study_field_categories' => ['Education', 'Engineering'],
            'preferred_countries' => ['Europe', 'Oceania'],
        ]);

        $match = $this->service->match($profile, $australia);

        $this->assertTrue($this->item($match, 'field')['fits']);
        $this->assertStringContainsString('Engineering', $this->item($match, 'field')['detail']);
        $this->assertTrue($this->item($match, 'location')['fits']);
        $this->assertSame(100, $match['percent']);

        $home = $this->scholarship(['study_countries' => ['Indonesia']]);
        $this->assertTrue($this->item($this->service->match($this->profile(['preferred_countries' => ['Indonesia', 'Europe']]), $home), 'location')['fits']);
        $this->assertFalse($this->item($this->service->match($this->profile(['preferred_countries' => ['Europe', 'Oceania']]), $home), 'location')['fits']);
    }
}
