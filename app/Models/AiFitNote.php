<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A cached AI note linking one student's experience to one scholarship's written
 * requirements. Only written by FitNoteService after validation; never decides eligibility.
 */
class AiFitNote extends Model
{
    // Set only by FitNoteService, never from request input.
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'content' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scholarship(): BelongsTo
    {
        return $this->belongsTo(Scholarship::class);
    }
}
