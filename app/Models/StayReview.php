<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StayReview extends Model
{
    public const PUBLIC_STATUSES = ['approved', 'published'];

    protected $hidden = ['private_feedback', 'reason', 'moderated_by'];

    protected function casts(): array
    {
        return ['published_at' => 'immutable_datetime', 'rating' => 'integer', 'moderated_at' => 'immutable_datetime'];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public static function published(): Builder
    {
        return static::query()->whereIn('stay_reviews.status', self::PUBLIC_STATUSES);
    }

    public function isUnpublishedLegacy(): bool
    {
        return in_array($this->status, ['pending', 'rejected'], true);
    }

    public function label(): string
    {
        return match ($this->status) {
            'pending', 'rejected' => 'Belum diterbitkan',
            'approved', 'published' => 'Diterbitkan',
            'private' => 'Masukan pribadi diterima',
        };
    }
}
