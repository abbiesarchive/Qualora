<?php

namespace App\Models;

use App\Observers\ScholarshipObserver;
use App\Support\LanguageTests;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[ObservedBy(ScholarshipObserver::class)]
class Scholarship extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'min_gpa' => 'decimal:2',
            'min_semester' => 'integer',
            'max_semester' => 'integer',
            'min_age' => 'integer',
            'max_age' => 'integer',
            'requires_financial_need' => 'boolean',
            'requires_degree_completed' => 'boolean',
            'min_experience_years' => 'decimal:1',
            'requires_civil_servant' => 'boolean',
            'majors' => 'array',
            'study_countries' => 'array',
            'study_field_categories' => 'array',
            'allowed_nationalities' => 'array',
            'language_tests' => 'array',
            'is_abroad' => 'boolean',
            'required_documents' => 'array',
            'open_date' => 'date',
            'deadline' => 'date',
            'interview_date' => 'date',
            'announcement_date' => 'date',
            'program_start_date' => 'date',
            'last_verified' => 'date',
            'year' => 'integer',
            'is_active' => 'boolean',
            'ai_checklist' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Kept for older code and the AI explanation: true when studying outside
        // Indonesia is possible (including "any country").
        static::saving(function (Scholarship $s): void {
            $s->is_abroad = $s->anyCountry() || array_diff($s->countries(), ['Indonesia']) !== [];

            // The cached AI explanation describes the stored data. When an admin changes
            // that data, drop the cache so the next click explains the new version.
            if ($s->exists && ! $s->isDirty(self::AI_CACHE_COLUMNS)) {
                $contentChanged = array_diff(array_keys($s->getDirty()), [...self::AI_CACHE_COLUMNS, 'updated_at', 'is_abroad']) !== [];

                if ($contentChanged) {
                    $s->ai_explanation = null;
                    $s->ai_checklist = null;
                }
            }
        });
    }

    /** Columns that hold the cached AI explanation and checklist. */
    public const AI_CACHE_COLUMNS = ['ai_explanation', 'ai_checklist'];

    /** Active, already open, and the deadline (if any) has not passed. */
    public function scopeOpen(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('open_date')->orWhereDate('open_date', '<=', today()))
            ->where(fn (Builder $q) => $q->whereNull('deadline')->orWhereDate('deadline', '>=', today()));
    }

    /**
     * Countries where the scholarship can be used: its own list plus any loaded
     * study requirements. An empty list means any country (the student chooses).
     *
     * @return list<string>
     */
    public function countries(): array
    {
        $fromRequirements = $this->relationLoaded('studyRequirements')
            ? $this->studyRequirements->pluck('study_country')->all()
            : [];

        return $this->cleanList([...($this->study_countries ?? []), ...$fromRequirements]);
    }

    public function anyCountry(): bool
    {
        return $this->countries() === [];
    }

    /** True when the student could study in $country (always, for "any country"). */
    public function offersCountry(string $country): bool
    {
        return $this->anyCountry() || in_array(mb_strtolower($country), array_map('mb_strtolower', $this->countries()), true);
    }

    /** "United Kingdom, Germany" or "Any country (your choice)". */
    public function countryLabel(): string
    {
        return $this->anyCountry() ? __('Any country (your choice)') : implode(', ', $this->countries());
    }

    /**
     * Fields of study the scholarship is limited to. Empty means open to all fields.
     *
     * @return list<string>
     */
    public function fields(): array
    {
        $fromRequirements = $this->relationLoaded('studyRequirements')
            ? $this->studyRequirements->pluck('study_field_category')->all()
            : [];

        return $this->cleanList([...($this->study_field_categories ?? []), ...$fromRequirements]);
    }

    /**
     * Language tests the scholarship accepts (any one is enough): its own list plus
     * any loaded detailed language requirements.
     *
     * @return list<array{test: string, min_score: float}>
     */
    public function languageTests(): array
    {
        $fromRequirements = $this->relationLoaded('languageRequirements')
            ? $this->languageRequirements->map(fn ($r) => ['test' => $r->certificate_type, 'min_score' => $r->minimum_score])->all()
            : [];

        return LanguageTests::clean([...($this->language_tests ?? []), ...$fromRequirements]);
    }

    /** @return list<string> */
    private function cleanList(array $values): array
    {
        $clean = [];
        foreach ($values as $value) {
            $value = trim((string) $value);
            if ($value !== '' && ! in_array(mb_strtolower($value), array_map('mb_strtolower', $clean), true)) {
                $clean[] = $value;
            }
        }

        return $clean;
    }

    public function savedBy(): HasMany
    {
        return $this->hasMany(SavedScholarship::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(UserApplication::class);
    }

    public function eligibility(): HasOne
    {
        return $this->hasOne(ScholarshipEligibility::class);
    }

    public function studyRequirements(): HasMany
    {
        return $this->hasMany(ScholarshipStudyRequirement::class);
    }

    public function languageRequirements(): HasMany
    {
        return $this->hasMany(ScholarshipLanguageRequirement::class);
    }

    public function benefitsList(): HasMany
    {
        return $this->hasMany(ScholarshipBenefit::class);
    }

    public function documentsList(): HasMany
    {
        return $this->hasMany(ScholarshipDocument::class);
    }

    public function selections(): HasMany
    {
        return $this->hasMany(ScholarshipSelection::class)->orderBy('stage_order');
    }

    public function getApplyUrlAttribute(): string
    {
        return $this->application_link ?: $this->official_url;
    }

    public function getDaysUntilDeadlineAttribute(): ?int
    {
        if (! $this->deadline) {
            return null;
        }

        return (int) today()->diffInDays($this->deadline, false);
    }

    public function getDaysUntilAnnouncementAttribute(): ?int
    {
        if (! $this->announcement_date) {
            return null;
        }

        return (int) today()->diffInDays($this->announcement_date, false);
    }
}
