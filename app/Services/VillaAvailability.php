<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\VillaUnit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class VillaAvailability
{
    /** @return Collection<int, Reservation> */
    public function reservations(
        string $monthStart,
        string $monthEnd,
        bool $includeGuest,
        ?string $checkIn,
        ?string $checkOut,
    ): Collection {
        $columns = ['id', 'check_in', 'check_out'];

        if ($includeGuest) {
            $columns[] = 'guest_name';
        }

        return Reservation::query()
            ->where(function (Builder $query) use ($monthStart, $monthEnd, $checkIn, $checkOut): void {
                $query->overlapping($monthStart, $monthEnd);

                if ($checkIn !== null && $checkOut !== null) {
                    $query->orWhere(fn (Builder $range) => $range->overlapping($checkIn, $checkOut));
                }
            })
            ->with(['units:id,name'])
            ->orderBy('check_in')
            ->orderBy('id')
            ->get($columns);
    }

    /**
     * @param  Collection<int, Reservation>  $reservations
     * @return array<int, true>
     */
    public function occupiedUnits(Collection $reservations, string $checkIn, string $checkOut): array
    {
        $occupied = [];

        foreach ($reservations as $reservation) {
            if ($reservation->check_in->toDateString() >= $checkOut || $reservation->check_out->toDateString() <= $checkIn) {
                continue;
            }

            foreach ($reservation->units as $unit) {
                $occupied[$unit->id] = true;
            }
        }

        return $occupied;
    }

    /**
     * @param  Collection<int, VillaUnit>  $units
     * @param  Collection<int, Reservation>  $reservations
     * @return array<int, list<array{day: int, date: string, status: string}|null>>
     */
    public function calendar(Carbon $month, Collection $units, Collection $reservations, bool $staff): array
    {
        $monthStart = $month->toDateString();
        $nextMonth = $month->copy()->addMonth()->toDateString();
        $occupied = [];

        foreach ($reservations as $reservation) {
            $start = max($monthStart, $reservation->check_in->toDateString());
            $end = min($nextMonth, $reservation->check_out->toDateString());

            for ($day = Carbon::parse($start, $month->timezone); $day->toDateString() < $end; $day->addDay()) {
                foreach ($reservation->units as $unit) {
                    $occupied[$unit->id][$day->toDateString()] = true;
                }
            }
        }

        $calendar = [];
        $today = today($month->timezone)->toDateString();
        $leadingDays = array_fill(0, $month->dayOfWeekIso - 1, null);

        foreach ($units as $unit) {
            $days = $leadingDays;

            for ($day = $month->copy(); $day->toDateString() < $nextMonth; $day->addDay()) {
                $date = $day->toDateString();
                $status = match (true) {
                    ! $staff && $date < $today => 'past',
                    isset($occupied[$unit->id][$date]) => 'occupied',
                    default => 'available',
                };

                $days[] = ['day' => $day->day, 'date' => $date, 'status' => $status];
            }

            $trailingDays = (7 - count($days) % 7) % 7;
            $calendar[$unit->id] = array_merge($days, array_fill(0, $trailingDays, null));
        }

        return $calendar;
    }
}
