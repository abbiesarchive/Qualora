<?php

namespace App\Services;

use App\Models\Profile;
use App\Models\Scholarship;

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
        $fields = $s->fields();

        if ($fields === []) {
            return $this->item('field', $label, true, __('Open to all fields, including :field.', ['field' => $this->labels($wanted)]));
        }

        $matching = array_values(array_filter($wanted, fn (string $w) => $this->inList($w, $fields)));

        return $this->item('field', $label, $matching !== [], $matching !== []
            ? __('Matches your interest in :field.', ['field' => $this->labels($matching)])
            : __('Focuses on :fields.', ['fields' => $this->labels($fields)]));
    }

    /**
     * The student's picks are regions ("Europe") or "Indonesia"; a scholarship lists
     * countries, or none for "any country". Any overlap is a fit.
     *
     * @param  list<string>  $wanted  any of these fits
     */
    private function locationItem(array $wanted, Scholarship $s): ?array
    {
        if ($wanted === []) {
            return null;
        }

        $label = __('Study location');

        if (in_array('Open to anywhere', $wanted, true)) {
            return $this->item('location', $label, true, __('You are open to studying anywhere.'));
        }

        if ($s->anyCountry()) {
            return $this->item('location', $label, true, __('You choose the country, so it can match :place.', ['place' => $this->labels($wanted)]));
        }

        $fits = $this->offersRegion($s, $wanted);
        $where = implode(', ', $s->countries());

        return $this->item('location', $label, $fits, $fits
            ? __('Study in :countries, as you prefer.', ['countries' => $where])
            : __('Study in :countries, you prefer :place.', ['countries' => $where, 'place' => $this->labels($wanted)]));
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

    /**
     * Study locations (the profile's region choices) the scholarship can be used in.
     * Null means any country: the student chooses, so every location fits.
     *
     * @return list<string>|null
     */
    public function regionsOf(Scholarship $s): ?array
    {
        if ($s->anyCountry()) {
            return null;
        }

        return array_values(array_unique(array_filter(array_map(
            fn (string $c) => mb_strtolower($c) === 'indonesia' ? 'Indonesia' : $this->regionOf($c),
            $s->countries(),
        ))));
    }

    /**
     * True when the scholarship can be used in at least one of $regions.
     * Used by the scholarship list's "Where you want to study" filter and the location match.
     *
     * @param  list<string>  $regions
     */
    public function offersRegion(Scholarship $s, array $regions): bool
    {
        if (in_array('Open to anywhere', $regions, true)) {
            return true;
        }

        $offered = $this->regionsOf($s);

        return $offered === null || array_intersect($regions, $offered) !== [];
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

    private function blank(?string $value): bool
    {
        return $value === null || trim($value) === '';
    }

    private function item(string $preference, string $label, ?bool $fits, string $detail): array
    {
        return ['preference' => $preference, 'label' => $label, 'fits' => $fits, 'detail' => $detail];
    }
}
