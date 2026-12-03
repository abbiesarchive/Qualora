<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One scholarship the discovery tool's AI found on one page. Written only by
 * DiscoveryService after validation; becomes a real scholarship only when an
 * admin reviews and saves it.
 */
class ScholarshipDraft extends Model
{
    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const DISCARDED = 'discarded';

    // Set only in code, never from request input.
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', self::PENDING);
    }

    public function scholarship(): BelongsTo
    {
        return $this->belongsTo(Scholarship::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
