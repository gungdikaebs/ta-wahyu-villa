<?php

namespace App\Models;

use Database\Factories\ReservationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['created_by', 'source', 'guest_name', 'check_in', 'check_out'])]
class Reservation extends Model
{
    /** @use HasFactory<ReservationFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'check_in' => 'immutable_date',
            'check_out' => 'immutable_date',
        ];
    }

    protected function checkIn(): Attribute
    {
        return Attribute::set(fn ($value): string => $this->asDateTime($value)->toDateString());
    }

    protected function checkOut(): Attribute
    {
        return Attribute::set(fn ($value): string => $this->asDateTime($value)->toDateString());
    }

    /** @return BelongsToMany<VillaUnit, $this> */
    public function units(): BelongsToMany
    {
        return $this->belongsToMany(VillaUnit::class);
    }

    /** @param Builder<Reservation> $query */
    #[Scope]
    protected function overlapping(Builder $query, string $checkIn, string $checkOut): void
    {
        $query->where('check_in', '<', $checkOut)
            ->where('check_out', '>', $checkIn);
    }
}
