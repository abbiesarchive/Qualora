<?php

namespace App\Services;

use App\Models\Profile;
use App\Models\Scholarship;
use App\Support\LanguageTests;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Deterministic eligibility engine. Pure PHP: no AI, no HTTP, no writes.
 *
 * A check's `passed` is true (met), false (not met) or null (unknown because the
 * profile has no value to compare). Unknown never counts as failed.
 *
 * Context and preference fields (achievements, goals, study plan, ...) never pass
 * or fail a rule. The study plan may only nudge ordering inside a status group.
 */
class EligibilityService
{
    /** A GPA shortfall up to this much counts as a near miss. */
    public const GPA_NEAR_MISS = 0.15;

    /** A work experience shortfall up to this many years counts as a near miss. */
    public const EXPERIENCE_NEAR_MISS = 0.5;

    /**
     * Words in a scholarship's free-text level that name each degree. "Pascasarjana"
     * and "postgraduate" cover both S2 and S3. Plain "graduate" is left out on
     * purpose: "S1 graduates" describes the applicant, not the level.
     */
    private const LEVEL_PATTERNS = [
        'S1' => '/\b(s1|d4|sarjana|bachelor\'?s?|undergraduate)\b/i',
        'S2' => '/\b(s2|master\'?s?|magister|msc|mba|pascasarjana|postgraduate)\b/i',
        'S3' => '/\b(s3|ph\.?\s?d|doctoral|doctorate|doktor(al)?|pascasarjana|postgraduate)\b/i',
    ];

    private const ANY_LEVEL = '/\b(all levels?|any levels?|semua jenjang)\b/i';

    /**
     * Rules left out of "X of Y requirements met" because they are about the
     * scholarship itself, not the student. They still count toward the status.
     */
    private const SCHOLARSHIP_RULES = ['is_active', 'deadline'];

    public const ELIGIBLE = 'eligible';

    public const ALMOST = 'almost';

    public const NOT_ELIGIBLE = 'not_eligible';

    /**
     * @return array{
     *     status: string,
     *     checks: list<array{rule: string, label: string, requirement: string, profile_value: ?string, passed: ?bool, detail: string, near_miss: bool}>,
     *     met: int,
     *     total: int,
     * }
     */
    public function check(?Profile $profile, Scholarship $scholarship): array
    {
        $checks = array_values(array_filter([
            $this->activeCheck($scholarship),
            $this->deadlineCheck($scholarship),
            $this->levelCheck($profile, $scholarship),
            $this->degreeCompletedCheck($profile, $scholarship),
            $this->gpaCheck($profile, $scholarship),
            $this->ageCheck($profile, $scholarship),
            $this->experienceCheck($profile, $scholarship),
            $this->civilServantCheck($profile, $scholarship),
            $this->financialNeedCheck($profile, $scholarship),
            $this->majorCheck($profile, $scholarship),
            $this->campusCheck($profile, $scholarship),
            $this->nationalityCheck($profile, $scholarship),
            $this->englishCheck($profile, $scholarship),
        ]));

        $failed = array_values(array_filter($checks, fn (array $c) => $c['passed'] === false));

        $status = match (true) {
            $failed === [] => self::ELIGIBLE,
            count($failed) === 1 && $failed[0]['near_miss'] => self::ALMOST,
            default => self::NOT_ELIGIBLE,
        };

        // "X of Y requirements met" counts rules about the student only, not whether
        // the scholarship is open.
        $about = array_filter($checks, fn (array $c) => ! in_array($c['rule'], self::SCHOLARSHIP_RULES, true));

        return [
            'status' => $status,
            'checks' => $checks,
            'met' => count(array_filter($about, fn (array $c) => $c['passed'] === true)),
            'total' => count($about),
        ];
    }

    public const SORTS = ['best', 'deadline', 'name'];

    /**
     * Check every scholarship and order the results.
     *
     * "best" (default): highest preference match % first (the pill on each card).
     * Ties go to eligible, then almost, then not eligible; then the larger share of
     * requirements met; then the nearest deadline. With no preferences set, the
     * eligibility order leads. Preferences never change a scholarship's status.
     * "deadline": nearest deadline first. "name": A to Z.
     *
     * @param  iterable<Scholarship>  $scholarships
     * @return Collection<int, array{scholarship: Scholarship, result: array, preference: array}>
     */
    public function rank(?Profile $profile, iterable $scholarships, string $sort = 'best'): Collection
    {
        $order = [self::ELIGIBLE => 0, self::ALMOST => 1, self::NOT_ELIGIBLE => 2];
        $preferences = new PreferenceMatchService;

        $byStatus = fn (array $a, array $b) => $order[$a['result']['status']] <=> $order[$b['result']['status']];
        $byPreference = fn (array $a, array $b) => ($b['preference']['percent'] ?? -1) <=> ($a['preference']['percent'] ?? -1);
        $byShareMet = fn (array $a, array $b) => $this->shareMet($b['result']) <=> $this->shareMet($a['result']);
        $byDeadline = fn (array $a, array $b) => ($a['scholarship']->deadline?->timestamp ?? PHP_INT_MAX) <=> ($b['scholarship']->deadline?->timestamp ?? PHP_INT_MAX);
        $byName = fn (array $a, array $b) => strnatcasecmp((string) $a['scholarship']->name, (string) $b['scholarship']->name);

        return collect($scholarships)
            ->map(fn (Scholarship $s) => [
                'scholarship' => $s,
                'result' => $this->check($profile, $s),
                'preference' => $preferences->match($profile, $s),
            ])
            ->sortBy(match ($sort) {
                'deadline' => [$byDeadline, $byName],
                'name' => [$byName],
                default => [$byPreference, $byStatus, $byShareMet, $byDeadline, $byName],
            })
            ->values();
    }

    /** Share of the student's requirements met; a scholarship with none counts as fully met. */
    private function shareMet(array $result): float
    {
        return $result['total'] > 0 ? $result['met'] / $result['total'] : 1.0;
    }

    private function activeCheck(Scholarship $s): array
    {
        $open = $s->is_active !== false;

        return $this->makeCheck(
            rule: 'is_active',
            label: __('Open for applications'),
            requirement: __('Currently open'),
            value: null,
            passed: $open,
            detail: $open ? __('This scholarship is currently listed as open.') : __('This scholarship is no longer listed as open.'),
        );
    }

    private function deadlineCheck(Scholarship $s): ?array
    {
        if ($s->deadline === null) {
            return null;
        }

        $open = ! $s->deadline->copy()->startOfDay()->lt(Carbon::today());
        $date = $s->deadline->translatedFormat('j M Y');

        return $this->makeCheck(
            rule: 'deadline',
            label: __('Deadline'),
            requirement: __('Apply by :date', ['date' => $date]),
            value: null,
            passed: $open,
            detail: $open ? __('The deadline is :date.', ['date' => $date]) : __('The deadline passed on :date.', ['date' => $date]),
        );
    }

    /**
     * Compares the scholarship's stated level (free text such as "S2", "S2/S3" or
     * "Master's and PhD") with the degree the student wants. A level we cannot
     * read is skipped; the student still sees it written on the scholarship page.
     */
    private function levelCheck(?Profile $p, Scholarship $s): ?array
    {
        if ($this->blank($s->level)) {
            return null;
        }

        $level = trim($s->level);
        $levels = preg_match(self::ANY_LEVEL, $level)
            ? array_keys(self::LEVEL_PATTERNS)
            : array_keys(array_filter(self::LEVEL_PATTERNS, fn (string $pattern) => (bool) preg_match($pattern, $level)));

        if ($levels === []) {
            return null;
        }

        $label = __('Degree level');
        $target = $p?->target_degree;

        if ($this->blank($target) || ! isset(Profile::TARGET_DEGREES[$target])) {
            return $this->unknown('level', $label, $level, __('Add the degree you want to study to check this rule.'));
        }

        $degree = __(Profile::TARGET_DEGREES[$target]);
        $ok = in_array($target, $levels, true);

        return $this->makeCheck('level', $label, $level, $degree, $ok, $ok
            ? __('Open to :degree applicants like you.', ['degree' => $degree])
            : __('This scholarship is for :level, and you are looking for :degree.', ['level' => $level, 'degree' => $degree]));
    }

    /**
     * Some scholarships only accept people who have already finished their previous
     * degree. An S1 student is a near miss: graduating is the one step left.
     */
    private function degreeCompletedCheck(?Profile $p, Scholarship $s): ?array
    {
        if ($this->requirement($s, 'requires_degree_completed') !== true) {
            return null;
        }

        $label = __('Degree completed');
        $requirement = __('Previous degree finished before applying');
        $status = $p?->academic_status;

        if ($this->blank($status) || ! isset(Profile::ACADEMIC_STATUSES[$status])) {
            return $this->unknown('degree_completed', $label, $requirement, __('Add your academic status to check this rule.'));
        }

        $value = __(Profile::ACADEMIC_STATUSES[$status]);
        $ok = $status !== 's1_student';

        return $this->makeCheck('degree_completed', $label, $requirement, $value, $ok, $ok
            ? __('You have finished your previous degree.')
            : __('You are still in S1. Finish your degree first, then you can apply.'), ! $ok);
    }

    private function gpaCheck(?Profile $p, Scholarship $s): ?array
    {
        $min = $this->requirement($s, 'min_gpa');
        if ($min === null) {
            return null;
        }
        $min = (float) $min;
        $minText = number_format($min, 2);
        $label = __('GPA');
        $requirement = __('Minimum :value', ['value' => $minText]);

        if ($p?->gpa === null) {
            return $this->unknown('min_gpa', $label, $requirement, __('Add your GPA to check this rule.'));
        }

        $gpa = (float) $p->gpa;
        $value = number_format($gpa, 2);

        if ($gpa >= $min) {
            return $this->makeCheck('min_gpa', $label, $requirement, $value, true, __('GPA :value meets the minimum of :min.', ['value' => $value, 'min' => $minText]));
        }

        $gap = round($min - $gpa, 2);
        $near = $gap <= self::GPA_NEAR_MISS + 1e-9;
        $detail = __('GPA :value, required :min.', ['value' => $value, 'min' => $minText]);
        if ($near) {
            $detail .= ' '.($p->academic_status === 's1_student'
                ? __('Only :gap away. A slightly higher GPA next term could change this.', ['gap' => number_format($gap, 2)])
                : __('Only :gap away.', ['gap' => number_format($gap, 2)]));
        }

        return $this->makeCheck('min_gpa', $label, $requirement, $value, false, $detail, $near);
    }

    private function ageCheck(?Profile $p, Scholarship $s): ?array
    {
        $min = $this->requirement($s, 'min_age');
        $max = $this->requirement($s, 'max_age');
        if ($min === null && $max === null) {
            return null;
        }

        $requirement = match (true) {
            $min !== null && $max !== null => __('Age :min to :max', ['min' => $min, 'max' => $max]),
            $min !== null => __('At least :min years old', ['min' => $min]),
            default => __('At most :max years old', ['max' => $max]),
        };

        if ($p?->age === null) {
            return $this->unknown('age', __('Age'), $requirement, __('Add your age to check this rule.'));
        }

        $age = (int) $p->age;
        $ok = ($min === null || $age >= (int) $min) && ($max === null || $age <= (int) $max);

        return $this->makeCheck('age', __('Age'), $requirement, __(':n years', ['n' => $age]), $ok, $ok
            ? __('Age :n is within the limit.', ['n' => $age])
            : __('Age :n, the limit is: :limit.', ['n' => $age, 'limit' => $requirement]));
    }

    private function experienceCheck(?Profile $p, Scholarship $s): ?array
    {
        $min = $this->requirement($s, 'min_experience_years');
        if ($min === null || (float) $min <= 0) {
            return null;
        }
        $min = (float) $min;
        $minText = $this->years($min);
        $label = __('Work experience');
        $requirement = __('At least :n years of work experience', ['n' => $minText]);

        if ($p?->work_experience_years === null) {
            return $this->unknown('experience', $label, $requirement, __('Add your years of work experience to check this rule.'));
        }

        $years = (float) $p->work_experience_years;
        $value = __(':n years', ['n' => $this->years($years)]);

        if ($years >= $min) {
            return $this->makeCheck('experience', $label, $requirement, $value, true, __(':n years of work experience meets the minimum.', ['n' => $this->years($years)]));
        }

        $gap = round($min - $years, 1);
        $near = $gap <= self::EXPERIENCE_NEAR_MISS + 1e-9;
        $detail = __(':n years of work experience, required :min.', ['n' => $this->years($years), 'min' => $minText]);
        if ($near) {
            $detail .= ' '.__('Only :gap years to go. A few more months of work could change this.', ['gap' => $this->years($gap)]);
        }

        return $this->makeCheck('experience', $label, $requirement, $value, false, $detail, $near);
    }

    private function civilServantCheck(?Profile $p, Scholarship $s): ?array
    {
        if ($this->requirement($s, 'requires_civil_servant') !== true) {
            return null;
        }
        $label = __('Civil servant (ASN)');
        $requirement = __('For civil servants (ASN) only');

        if ($p?->is_civil_servant === null) {
            return $this->unknown('civil_servant', $label, $requirement, __('Add whether you are a civil servant (ASN) to check this rule.'));
        }

        $ok = $p->is_civil_servant === true;

        return $this->makeCheck('civil_servant', $label, $requirement, $ok ? __('Yes') : __('No'), $ok, $ok
            ? __('You are a civil servant, which this scholarship requires.')
            : __('This scholarship is only for civil servants (ASN).'));
    }

    private function financialNeedCheck(?Profile $p, Scholarship $s): ?array
    {
        if ($this->requirement($s, 'requires_financial_need') !== true) {
            return null;
        }
        $label = __('Financial need');
        $requirement = __('For students with financial need');

        if ($p?->has_financial_need === null) {
            return $this->unknown('financial_need', $label, $requirement, __('Add your financial situation to check this rule.'));
        }

        $ok = $p->has_financial_need === true;

        return $this->makeCheck('financial_need', $label, $requirement, $ok ? __('Yes') : __('No'), $ok, $ok
            ? __('You indicated financial need, which this scholarship looks for.')
            : __('This scholarship is for students with financial need.'));
    }

    private function majorCheck(?Profile $p, Scholarship $s): ?array
    {
        $majors = $this->list($this->requirement($s, 'majors'));
        if ($majors === []) {
            return null;
        }
        $requirement = implode(', ', $majors);

        if ($this->blank($p?->major)) {
            return $this->makeCheck('major', __('Major'), $requirement, null, null, __('Add your major to check this rule.'), false, $majors);
        }

        $ok = $this->inList($p->major, $majors);

        return $this->makeCheck('major', __('Major'), $requirement, $p->major, $ok, $ok
            ? __(':major is one of the accepted majors.', ['major' => $p->major])
            : __(':major is not one of the accepted majors listed above.', ['major' => $p->major]), false, $majors);
    }

    private function campusCheck(?Profile $p, Scholarship $s): ?array
    {
        if ($this->blank($s->campus)) {
            return null; // national scholarship
        }

        if ($this->blank($p?->campus)) {
            return $this->unknown('campus', __('Campus'), $s->campus, __('Add your campus to check this rule.'));
        }

        $ok = mb_strtolower(trim($p->campus)) === mb_strtolower(trim($s->campus));

        return $this->makeCheck('campus', __('Campus'), $s->campus, $p->campus, $ok, $ok
            ? __('Your campus matches.')
            : __(':campus, this scholarship is for :required.', ['campus' => $p->campus, 'required' => $s->campus]));
    }

    private function nationalityCheck(?Profile $p, Scholarship $s): ?array
    {
        $allowed = $this->list($this->requirement($s, 'allowed_nationalities'));
        if ($allowed === []) {
            return null;
        }
        $requirement = implode(', ', $allowed);

        if ($this->blank($p?->nationality)) {
            return $this->unknown('nationality', __('Nationality'), $requirement, __('Add your nationality to check this rule.'));
        }

        $ok = $this->inList($p->nationality, $allowed);

        return $this->makeCheck('nationality', __('Nationality'), $requirement, $p->nationality, $ok, $ok
            ? __(':nationality is accepted.', ['nationality' => $p->nationality])
            : __(':nationality, accepted: :list.', ['nationality' => $p->nationality, 'list' => $requirement]));
    }

    /**
     * Passes when ANY accepted test is met. A test the student has not taken is
     * unknown, never failed; only scores below every accepted minimum fail.
     */
    private function englishCheck(?Profile $p, Scholarship $s): ?array
    {
        $accepted = $s->languageTests();
        if ($accepted === []) {
            return null;
        }

        $label = __('Language test');
        $labels = array_map(fn (array $t) => LanguageTests::label($t['test'], $t['min_score']), $accepted);
        $requirement = count($labels) === 1
            ? __(':test or higher', ['test' => $labels[0]])
            : __('Any one of: :tests', ['tests' => implode(', ', $labels)]);

        // The student's certificates for tests this scholarship accepts.
        $taken = [];
        foreach ($p?->languages ?? [] as $language) {
            $test = LanguageTests::canonical($language->certificate_type);
            $score = LanguageTests::score($language->certificate_score);
            foreach ($accepted as $t) {
                if ($test === $t['test'] && $score !== null) {
                    $taken[] = ['test' => $test, 'score' => $score, 'min' => $t['min_score']];
                }
            }
        }

        if ($taken === []) {
            $names = implode(' / ', array_column($accepted, 'test'));

            return $this->unknown('english', $label, $requirement, __('Add your :type score to check this rule.', ['type' => $names]));
        }

        foreach ($taken as $t) {
            if (LanguageTests::meets($t['test'], $t['score'], $t['min'])) {
                $yours = LanguageTests::label($t['test'], $t['score']);

                return $this->makeCheck('english', $label, $requirement, $yours, true, __(':yours meets the minimum.', ['yours' => $yours]));
            }
        }

        $yours = implode(', ', array_map(fn (array $t) => LanguageTests::label($t['test'], $t['score']), $taken));
        $needed = implode(', ', array_map(fn (array $t) => LanguageTests::label($t['test'], $t['min']), $taken));

        return $this->makeCheck('english', $label, $requirement, $yours, false, __(':yours, required :min.', ['yours' => $yours, 'min' => $needed]));
    }

    /** Scholarship column first (what admins edit), then the detailed eligibility record. */
    private function requirement(Scholarship $s, string $field): mixed
    {
        $value = $s->{$field};
        if ($value === null || $value === []) {
            $value = $s->eligibility?->{$field};
        }

        return $value === [] ? null : $value;
    }

    /** 2.0 -> "2", 1.5 -> "1.5". */
    private function years(float $years): string
    {
        return rtrim(rtrim(number_format($years, 1, '.', ''), '0'), '.');
    }

    /** @return list<string> */
    private function list(mixed $value): array
    {
        return array_values(array_filter(array_map(
            fn ($v) => trim((string) $v),
            is_array($value) ? $value : [],
        ), fn (string $v) => $v !== ''));
    }

    /** @param  list<string>  $list */
    private function inList(string $value, array $list): bool
    {
        return in_array(mb_strtolower(trim($value)), array_map('mb_strtolower', $list), true);
    }

    private function blank(mixed $value): bool
    {
        return $value === null || trim((string) $value) === '';
    }

    private function unknown(string $rule, string $label, string $requirement, string $detail): array
    {
        return $this->makeCheck($rule, $label, $requirement, null, null, $detail);
    }

    private function makeCheck(string $rule, string $label, string $requirement, ?string $value, ?bool $passed, string $detail, bool $nearMiss = false, array $items = []): array
    {
        return [
            'rule' => $rule,
            'label' => $label,
            'requirement' => $requirement,
            'profile_value' => $value,
            'passed' => $passed,
            'detail' => $detail,
            'near_miss' => $nearMiss,
            'items' => $items,
        ];
    }
}
