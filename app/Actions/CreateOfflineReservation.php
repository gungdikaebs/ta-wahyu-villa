<?php

namespace App\Actions;

use App\Models\Reservation;
use App\Models\User;
use App\Models\VillaUnit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateOfflineReservation
{
    /** @param list<int> $unitIds */
    public function handle(User $admin, string $guestName, string $checkIn, string $checkOut, array $unitIds): void
    {
        sort($unitIds, SORT_NUMERIC);

        DB::transaction(function () use ($admin, $guestName, $checkIn, $checkOut, $unitIds): void {
            // Lock each unit in the same order before checking or writing its schedule.
            foreach ($unitIds as $unitId) {
                if (VillaUnit::query()->lockForUpdate()->find($unitId, ['id']) === null) {
                    throw ValidationException::withMessages(['unit_ids' => 'Unit yang dipilih tidak ditemukan.']);
                }
            }

            $conflict = Reservation::query()
                ->overlapping($checkIn, $checkOut)
                ->whereHas('units', fn (Builder $query) => $query->whereKey($unitIds))
                ->lockForUpdate()
                ->first(['id']);

            if ($conflict !== null) {
                throw ValidationException::withMessages([
                    'unit_ids' => 'Setidaknya satu unit yang dipilih sudah terisi pada tanggal tersebut.',
                ]);
            }

            $reservation = Reservation::query()->create([
                'created_by' => $admin->getKey(),
                'source' => 'offline',
                'guest_name' => $guestName,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
            ]);

            $reservation->units()->attach($unitIds);
        }, attempts: 3);
    }
}
