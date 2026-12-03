<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

// user_id is deliberately not fillable: it is always set through $user->profile().
#[Fillable([
    'campus', 'major', 'semester', 'gpa', 'age', 'nationality', 'has_financial_need',
    'academic_status', 'target_degree', 'work_experience_years', 'is_civil_servant',
])]
class Profile extends Model
{
    /** Where the student is now (value => label). Only s1_student has no finished degree yet. */
    public const ACADEMIC_STATUSES = [
        's1_student' => 'S1 student',
        's1_graduate' => 'S1 graduate',
        's2_graduate' => 'S2 graduate',
        'professional' => 'Working professional',
    ];

    /** The degree the student wants a scholarship for (value => label). */
    public const TARGET_DEGREES = [
        'S2' => "Master's (S2)",
        'S3' => 'PhD (S3)',
    ];

    protected $guarded = ['id', 'user_id'];

    protected function casts(): array
    {
        return [
            'semester' => 'integer',
            'gpa' => 'decimal:2',
            'age' => 'integer',
            'has_financial_need' => 'boolean',
            'work_experience_years' => 'decimal:1',
            'is_civil_servant' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function studyPlan(): HasOne
    {
        return $this->hasOne(UserStudyPlan::class, 'profile_id');
    }

    public function languages(): HasMany
    {
        return $this->hasMany(UserLanguage::class, 'profile_id');
    }

    public function experiences(): HasMany
    {
        return $this->hasMany(UserExperience::class, 'profile_id');
    }
}
