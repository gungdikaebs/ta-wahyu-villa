<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use Carbon\CarbonImmutable;
use Database\Factories\ReservationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['created_by', 'source', 'guest_name', 'check_in', 'check_out', 'status', 'guests', 'total_amount'])]
class Reservation extends Model
{
    /** @use HasFactory<ReservationFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => ReservationStatus::Confirmed->value,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'check_in' => 'immutable_date',
            'check_out' => 'immutable_date',
            'status' => ReservationStatus::class,
            'guests' => 'integer',
            'total_amount' => 'integer',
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

    public function belongsToCustomer(User $customer): bool
    {
        return $this->source === 'online' && (int) $this->created_by === $customer->getKey();
    }

    public function stayReview(): HasOne
    {
        return $this->hasOne(StayReview::class);
    }

    public static function openForFeedback(): Builder
    {
        return static::query()->where('source', 'online')
            ->where('status', ReservationStatus::Confirmed->value)
            ->where('check_in', '<=', today(config('app.villa_timezone'))->toDateString())
            ->whereHas('payment', fn (Builder $query) => $query->where('status', PaymentStatus::Paid->value));
    }

    public static function awaitingPublicReview(): Builder
    {
        return static::openForFeedback()
            ->whereDoesntHave('stayReview', fn (Builder $query) => $query->whereNotNull('rating'));
    }

    public function customerCancellationDeadline(): CarbonImmutable
    {
        return $this->check_in->subDays(3);
    }

    public function canBeCancelledByCustomer(): bool
    {
        return $this->source === 'online'
            && in_array($this->status, [ReservationStatus::Pending, ReservationStatus::Confirmed], true)
            && today(config('app.villa_timezone'))->toDateString() <= $this->customerCancellationDeadline()->toDateString();
    }

    /** @return BelongsToMany<VillaUnit, $this> */
    public function units(): BelongsToMany
    {
        return $this->belongsToMany(VillaUnit::class)->withPivot('nightly_rate');
    }

    /** @return BelongsTo<User, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasOne<Payment, $this> */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    /** @param Builder<Reservation> $query */
    #[Scope]
    protected function blocksInventory(Builder $query): void
    {
        $query->where('status', ReservationStatus::Confirmed->value);
    }

    /** @param Builder<Reservation> $query */
    #[Scope]
    protected function overlapping(Builder $query, string $checkIn, string $checkOut): void
    {
        $query->where('check_in', '<', $checkOut)
            ->where('check_out', '>', $checkIn);
    }
}
