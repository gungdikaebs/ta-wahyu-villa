<?php

namespace App\Actions;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\User;
use App\Services\VillaAvailability;
use Illuminate\Support\Facades\DB;

class CreateOfflineReservation
{
    public function __construct(private VillaAvailability $availability) {}

    /** @param list<int> $unitIds */
    public function handle(User $admin, string $guestName, string $checkIn, string $checkOut, array $unitIds): void
    {
        DB::transaction(function () use ($admin, $guestName, $checkIn, $checkOut, $unitIds): void {
            $this->availability->lockRooms($unitIds);
            $this->availability->ensureAvailable($unitIds, $checkIn, $checkOut);

            $reservation = Reservation::query()->create([
                'created_by' => $admin->getKey(),
                'source' => 'offline',
                'guest_name' => $guestName,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'status' => ReservationStatus::Confirmed,
            ]);

            $reservation->units()->attach($unitIds);
        }, attempts: 3);
    }
}
