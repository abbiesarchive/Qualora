<?php

namespace App\Support;

use App\Models\UserStudyPlan;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;

/**
 * Validation + list normalisation shared by the admin form and the AI import
 * review, so reviewed AI output is held to exactly the same rules as hand entry.
 */
class ScholarshipRules
{
    public const LIST_FIELDS = ['majors', 'allowed_nationalities', 'required_documents'];

    public const MAX_LANGUAGE_TESTS = 6;

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(mixed $year, ?int $ignoreId = null): array
    {
        $uniqueName = Rule::unique('scholarships', 'name')
            ->where(fn (Builder $query) => $query->where('year', $year));

        if ($ignoreId !== null) {
            $uniqueName->ignore($ignoreId);
        }

        return [
            'name' => ['required', 'string', 'max:255', $uniqueName],
            'provider' => ['required', 'string', 'max:255'],
            'campus' => ['nullable', 'string', 'max:255'],
            'level' => ['nullable', 'string', 'max:255'],
            'min_gpa' => ['nullable', 'numeric', 'min:0', 'max:9.99'],
            'min_semester' => ['nullable', 'integer', 'min:1', 'max:255'],
            'max_semester' => ['nullable', 'integer', 'min:1', 'max:255'],
            'min_age' => ['nullable', 'integer', 'min:1', 'max:255'],
            'max_age' => ['nullable', 'integer', 'min:1', 'max:255'],
            'requires_financial_need' => ['nullable', 'boolean'],
            'requires_degree_completed' => ['nullable', 'boolean'],
            'min_experience_years' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'requires_civil_servant' => ['nullable', 'boolean'],
            'majors' => ['nullable', 'string'],
            'allowed_nationalities' => ['nullable', 'string'],
            // Any one of these tests is enough. A row with a test needs a minimum.
            'language_tests' => ['nullable', 'array', 'max:'.self::MAX_LANGUAGE_TESTS],
            'language_tests.*.test' => ['nullable', 'string', Rule::in(LanguageTests::names())],
            'language_tests.*.min_score' => ['nullable', 'numeric', 'min:0', 'max:9999', 'required_with:language_tests.*.test'],
            'scholarship_type' => ['nullable', Rule::in(['full', 'partial'])],
            'study_field_categories' => ['nullable', 'array'],
            'study_field_categories.*' => ['string', Rule::in(UserStudyPlan::FIELDS)],
            // Pick at least one country, or tick "any country" (the student chooses).
            'any_country' => ['nullable', 'boolean'],
            'study_countries' => ['nullable', 'array', 'required_unless:any_country,1,true'],
            'study_countries.*' => ['string', Rule::in(config('countries'))],
            'other_requirements' => ['nullable', 'string'],
            'required_documents' => ['nullable', 'string'],
            'benefits' => ['nullable', 'string'],
            'open_date' => ['nullable', 'date'],
            'deadline' => ['nullable', 'date'],
            'announcement_date' => ['nullable', 'date'],
            'official_url' => ['required', 'url', 'max:255'],
            'contact_info' => ['nullable', 'string', 'max:1000'],
            'last_verified' => ['required', 'date'],
            'year' => ['required', 'integer', 'min:2000', 'max:65535'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'name.unique' => 'A scholarship with this name is already saved for this year. Edit that one instead, untick this row, or change the year for a new intake.',
            'study_countries.required_unless' => 'Pick at least one country, or tick "Any country".',
            'language_tests.*.min_score.required_with' => 'Add the minimum score for this test.',
        ];
    }

    /**
     * Convert admin input into normalized scholarship attributes.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public static function normalizeForStorage(array $validated): array
    {
        foreach (self::LIST_FIELDS as $field) {
            $text = $validated[$field] ?? '';
            // Names can contain commas ("French history, language, and civilization"),
            // so split on new lines or semicolons when present; only a single plain
            // line is treated as a comma-separated list.
            $separator = preg_match('/[\r\n;]/', $text) ? '/[\r\n;]+/' : '/,/';
            $items = preg_split($separator, $text) ?: [];
            $validated[$field] = array_values(array_unique(array_filter(array_map('trim', $items))));
        }

        foreach (['study_countries', 'study_field_categories'] as $field) {
            $items = array_values(array_unique(array_filter((array) ($validated[$field] ?? []), fn ($v) => is_string($v) && trim($v) !== '')));
            $validated[$field] = $items === [] ? null : $items;
        }

        $tests = LanguageTests::clean($validated['language_tests'] ?? []);
        $validated['language_tests'] = $tests === [] ? null : $tests;

        // "Any country" wins over a half-filled list; it is not a column itself.
        if (! empty($validated['any_country'])) {
            $validated['study_countries'] = null;
        }
        unset($validated['any_country']);

        return $validated;
    }
}
