<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\VillaUnit;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class ReservationQuote
{
    /** @param Collection<int, VillaUnit> $rooms */
    public function store(Reservation $reservation, Collection $rooms): void
    {
        $nights = (int) $reservation->check_in->diffInDays($reservation->check_out);
        $total = 0;
        $rates = [];

        foreach ($rooms as $room) {
            $rate = $room->nightly_rate;

            if ($rate === null || $rate <= 0) {
                throw ValidationException::withMessages(['unit_ids' => __('Tarif kamar belum ditetapkan. Hubungi admin villa.')]);
            }

            if ($nights <= 0 || $rate > intdiv(2147483647 - $total, $nights)) {
                throw ValidationException::withMessages(['unit_ids' => __('Total tagihan melebihi batas nominal pembayaran.')]);
            }

            $total += $rate * $nights;
            $rates[$room->id] = ['nightly_rate' => $rate];
        }

        if ($total <= 0) {
            throw ValidationException::withMessages(['unit_ids' => __('Tidak ada nominal tagihan yang valid.')]);
        }

        $reservation->units()->sync($rates);
        $reservation->update(['total_amount' => $total]);
    }
}
