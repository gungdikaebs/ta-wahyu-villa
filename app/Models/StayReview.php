<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StayReview extends Model
{
    protected $hidden = ['private_feedback', 'reason', 'moderated_by'];

    protected function casts(): array
    {
        return ['revision' => 'integer', 'rating' => 'integer', 'moderated_at' => 'immutable_datetime'];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public static function published(): Builder
    {
        return static::query()->where('stay_reviews.status', 'approved');
    }

    public function label(): string
    {
        return match ($this->status) {
            'pending' => 'Menunggu moderasi',
            'approved' => 'Diterbitkan',
            'rejected' => 'Perlu revisi',
            'private' => 'Masukan pribadi diterima',
        };
    }
}
