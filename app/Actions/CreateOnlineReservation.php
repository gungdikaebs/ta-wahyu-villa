<?php

namespace App\Actions;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\User;
use App\Services\ReservationQuote;
use App\Services\VillaAvailability;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateOnlineReservation
{
    public function __construct(private VillaAvailability $availability, private ReservationQuote $quote) {}

    /** @param list<int> $unitIds */
    public function handle(User $customer, string $checkIn, string $checkOut, array $unitIds, ?int $guests): Reservation
    {
        return DB::transaction(function () use ($customer, $checkIn, $checkOut, $unitIds, $guests): Reservation {
            $rooms = $this->availability->lockRooms($unitIds);

            if ($checkIn < today(config('app.villa_timezone'))->toDateString()) {
                throw ValidationException::withMessages(['check_in' => 'Tanggal check-in tidak boleh sebelum hari ini di Bali.']);
            }

            $this->availability->ensureCapacity($rooms, $guests);
            $this->availability->ensureAvailable($unitIds, $checkIn, $checkOut);

            $reservation = Reservation::query()->create([
                'created_by' => $customer->getKey(),
                'source' => 'online',
                'guest_name' => $customer->name,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'status' => ReservationStatus::Pending,
                'guests' => $guests,
            ]);

            $this->quote->store($reservation, $rooms);

            return $reservation;
        }, attempts: 3);
    }
}
