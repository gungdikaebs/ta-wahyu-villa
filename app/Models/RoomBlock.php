<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['room_id', 'starts_on', 'ends_on', 'reason', 'created_by'])]
class RoomBlock extends Model
{
    protected function casts(): array
    {
        return ['starts_on' => 'immutable_date', 'ends_on' => 'immutable_date', 'released_at' => 'immutable_datetime'];
    }

    protected function startsOn(): Attribute
    {
        return Attribute::set(fn ($value): string => $this->asDateTime($value)->toDateString());
    }

    protected function endsOn(): Attribute
    {
        return Attribute::set(fn ($value): string => $this->asDateTime($value)->toDateString());
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(VillaUnit::class, 'room_id');
    }

    public static function overlapping(string $from, string $until): Builder
    {
        return static::query()->where('starts_on', '<', $until)
            ->where('ends_on', '>', $from)
            ->whereColumn('starts_on', '<', 'ends_on');
    }
}
