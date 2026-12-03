<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Light "what are you looking for" preferences. Used only to help order and
 * suggest scholarships; never to pass or fail an eligibility rule.
 */
#[Fillable([
    'study_field_categories',
    'preferred_countries',
    'preferred_funding',
])]
class UserStudyPlan extends Model
{
    use HasUuids;

    public const FIELDS = [
        'Technology & Computing',
        'Engineering',
        'Business & Economics',
        'Health & Medicine',
        'Science & Mathematics',
        'Social Sciences & Law',
        'Arts, Design & Humanities',
        'Education',
        'Other',
    ];

    public const LOCATIONS = [
        'Indonesia',
        'Asia (outside Indonesia)',
        'Europe',
        'North America',
        'Oceania',
        'Open to anywhere',
    ];

    /** Stored value => label. Compared with the scholarship's funding (full / partial). */
    public const FUNDING = [
        'full' => 'Fully funded',
        'partial' => 'Partial funding',
    ];

    protected $table = 'user_study_plans';

    protected $primaryKey = 'user_study_plans_id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** The multi-select preferences, each stored as a JSON list. */
    public const LIST_FIELDS = ['study_field_categories', 'preferred_countries'];

    protected function casts(): array
    {
        return [
            'study_field_categories' => 'array',
            'preferred_countries' => 'array',
        ];
    }

    /**
     * Form input for a multi-select: drop blanks (the hidden "nothing picked" input)
     * and duplicates. An empty choice is stored as null, meaning "no preference".
     *
     * @return list<mixed>|null
     */
    public static function cleanList(mixed $value): ?array
    {
        if (! is_array($value)) {
            return $value === null || $value === '' ? null : [$value];
        }

        $items = array_values(array_unique(array_filter($value, fn ($v) => $v !== null && $v !== ''), SORT_REGULAR));

        return $items === [] ? null : $items;
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }
}
