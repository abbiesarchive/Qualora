<?php

namespace App\Services;

use App\Models\Profile;
use App\Models\Scholarship;
use Illuminate\Support\Collection;

/**
 * How well a scholarship fits what the student is looking for (field of interest,
 * study location, funding). Pure PHP: no AI, no HTTP, no writes.
 *
 * This is a "you might like this" signal only. It never passes or fails an
 * eligibility rule; it only orders scholarships inside the same eligibility group.
 */
class PreferenceMatchService
{
    /** Study destinations mapped to the regions students can pick in their profile. */
    private const REGIONS = [
        'Asia (outside Indonesia)' => [
            'Japan', 'South Korea', 'Korea', 'China', 'Taiwan', 'Hong Kong', 'Singapore', 'Malaysia',
            'Thailand', 'Vietnam', 'Philippines', 'Brunei', 'India', 'Turkey', 'Türkiye',
            'United Arab Emirates', 'Saudi Arabia', 'Qatar',
        ],
        'Europe' => [
            'United Kingdom', 'Germany', 'Netherlands', 'France', 'Italy', 'Spain', 'Sweden', 'Norway',
            'Denmark', 'Finland', 'Belgium', 'Switzerland', 'Austria', 'Ireland', 'Poland', 'Hungary',
            'Czechia', 'Czech Republic', 'Portugal',
        ],
        'North America' => ['United States', 'USA', 'Canada', 'Mexico'],
        'Oceania' => ['Australia', 'New Zealand'],
    ];

    /**
     * @return array{
     *     percent: ?int,
     *     fits: int,
     *     total: int,
     *     items: list<array{preference: string, label: string, fits: ?bool, detail: string}>,
     * }
     */
    public function match(?Profile $profile, Scholarship $scholarship): array
    {
        $plan = $profile?->studyPlan;

        $items = array_values(array_filter([
            $this->fieldItem($this->picks($plan?->study_field_categories), $scholarship),
            $this->locationItem($this->picks($plan?->preferred_countries), $scholarship),
            $this->fundingItem($plan?->preferred_funding, $scholarship),
        ]));

        // Like eligibility, "not stated" by the scholarship is left out instead of counting against it.
        $known = array_filter($items, fn (array $i) => $i['fits'] !== null);
        $fits = count(array_filter($known, fn (array $i) => $i['fits'] === true));
        $total = count($known);

        return [
            'percent' => $total > 0 ? (int) round($fits / $total * 100) : null,
            'fits' => $fits,
            'total' => $total,
            'items' => $items,
        ];
    }

    /** 'full', 'partial' or null when the scholarship does not say. */
    public function fundingOf(Scholarship $s): ?string
    {
        $values = array_map(
            fn ($v) => mb_strtolower(trim((string) $v)),
            [$s->scholarship_type, $s->scholarship_category],
        );

        return match (true) {
            (bool) array_intersect($values, ['full', 'fully funded']) => 'full',
            (bool) array_intersect($values, ['partial', 'partially funded']) => 'partial',
            default => null,
        };
    }

    /** @param  list<string>  $wanted  any of these fits */
    private function fieldItem(array $wanted, Scholarship $s): ?array
    {
        if ($wanted === []) {
            return null;
        }

        $label = __('Field of interest');
        $fields = $this->studyRequirements($s)
            ->pluck('study_field_category')
            ->push($s->study_field_category)
            ->map(fn ($f) => trim((string) $f))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($fields === []) {
            return $this->item('field', $label, true, __('Open to all fields, including :field.', ['field' => $this->labels($wanted)]));
        }

        $matching = array_values(array_filter($wanted, fn (string $w) => $this->inList($w, $fields)));

        return $this->item('field', $label, $matching !== [], $matching !== []
            ? __('Matches your interest in :field.', ['field' => $this->labels($matching)])
            : __('Focuses on :fields.', ['fields' => $this->labels($fields)]));
    }

    /** @param  list<string>  $wanted  any of these fits */
    private function locationItem(array $wanted, Scholarship $s): ?array
    {
        if ($wanted === []) {
            return null;
        }

        $label = __('Study location');

        if (in_array('Open to anywhere', $wanted, true)) {
            return $this->item('location', $label, true, __('You are open to studying anywhere.'));
        }

        $place = $this->labels($wanted);

        if (! $s->is_abroad) {
            $fits = in_array('Indonesia', $wanted, true);

            return $this->item('location', $label, $fits, $fits
                ? __('Study in Indonesia, as you prefer.')
                : __('Study in Indonesia, you prefer :place.', ['place' => $place]));
        }

        $abroad = array_values(array_diff($wanted, ['Indonesia']));

        if ($abroad === []) {
            return $this->item('location', $label, false, __('Study abroad, you prefer Indonesia.'));
        }

        $countries = $this->studyRequirements($s)
            ->pluck('study_country')
            ->push($s->study_country)
            ->map(fn ($c) => trim((string) $c))
            ->filter()
            ->unique()
            ->values()
            ->all();

        // Abroad, but no destination stated: it fits a student who wants to go abroad.
        if ($countries === []) {
            return $this->item('location', $label, true, __('Study abroad, as you prefer.'));
        }

        $regions = array_map(fn (string $c) => $this->regionOf($c), $countries);
        $fits = array_intersect($abroad, $regions) !== [];

        return $this->item('location', $label, $fits, $fits
            ? __('Study in :countries, as you prefer.', ['countries' => implode(', ', $countries)])
            : __('Study in :countries, you prefer :place.', ['countries' => implode(', ', $countries), 'place' => $place]));
    }

    private function fundingItem(?string $wanted, Scholarship $s): ?array
    {
        if ($this->blank($wanted)) {
            return null;
        }

        $label = __('Funding');
        $funding = $this->fundingOf($s);

        if ($funding === null) {
            return $this->item('funding', $label, null, __('Funding type not stated.'));
        }

        $fits = $funding === $wanted;
        $text = $funding === 'full' ? __('Fully funded') : __('Partial funding');

        return $this->item('funding', $label, $fits, $fits
            ? __(':funding, as you prefer.', ['funding' => $text])
            : __(':funding, you prefer something else.', ['funding' => $text]));
    }

    /** @return list<string> the student's picks, blanks removed */
    private function picks(mixed $value): array
    {
        return array_values(array_filter(
            array_map(fn ($v) => trim((string) $v), is_array($value) ? $value : [$value]),
            fn (string $v) => $v !== '',
        ));
    }

    /** @param  list<string>  $values */
    private function labels(array $values): string
    {
        return implode(', ', array_map(fn (string $v) => __($v), $values));
    }

    /** @param  list<string>  $list */
    private function inList(string $value, array $list): bool
    {
        return in_array(mb_strtolower($value), array_map('mb_strtolower', $list), true);
    }

    private function regionOf(string $country): ?string
    {
        foreach (self::REGIONS as $region => $countries) {
            if (in_array(mb_strtolower($country), array_map('mb_strtolower', $countries), true)) {
                return $region;
            }
        }

        return null;
    }

    /** Only use study requirements that were loaded, so this stays free of queries. */
    private function studyRequirements(Scholarship $s): Collection
    {
        return $s->relationLoaded('studyRequirements') ? $s->studyRequirements->toBase() : collect();
    }

    private function blank(?string $value): bool
    {
        return $value === null || trim($value) === '';
    }

    private function item(string $preference, string $label, ?bool $fits, string $detail): array
    {
        return ['preference' => $preference, 'label' => $label, 'fits' => $fits, 'detail' => $detail];
    }
}
