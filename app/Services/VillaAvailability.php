<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Reservation;
use App\Models\RoomBlock;
use App\Models\VillaUnit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class VillaAvailability
{
    /**
     * @param  list<int>  $roomIds
     * @return Collection<int, VillaUnit>
     */
    public function lockRooms(array $roomIds): Collection
    {
        sort($roomIds, SORT_NUMERIC);
        $rooms = new Collection;

        // Every path that changes occupied nights locks the same room rows first.
        foreach ($roomIds as $roomId) {
            $room = VillaUnit::query()->lockForUpdate()->find($roomId);

            if ($room === null) {
                throw ValidationException::withMessages(['unit_ids' => __('Kamar yang dipilih tidak ditemukan.')]);
            }

            $rooms->push($room);
        }

        return $rooms;
    }

    /** @param list<int> $roomIds */
    public function ensureAvailable(array $roomIds, string $checkIn, string $checkOut, ?int $exceptReservationId = null): void
    {
        if (RoomBlock::overlapping($checkIn, $checkOut)->whereIn('room_id', $roomIds)
            ->lockForUpdate()->first(['id'])) {
            throw ValidationException::withMessages(['unit_ids' => __('Kamar yang dipilih tidak tersedia pada periode tersebut.')]);
        }

        // Join the pivot in the locking read so MySQL sees the latest committed bookings.
        $conflict = Reservation::query()
            ->when($exceptReservationId !== null, fn (Builder $query) => $query->where('reservations.id', '!=', $exceptReservationId))
            ->blocksInventory()
            ->overlapping($checkIn, $checkOut)
            ->join('reservation_villa_unit', 'reservations.id', '=', 'reservation_villa_unit.reservation_id')
            ->whereIn('reservation_villa_unit.villa_unit_id', $roomIds)
            ->lockForUpdate()
            ->first(['reservations.id']);

        if ($conflict !== null) {
            throw ValidationException::withMessages([
                'unit_ids' => __('Setidaknya satu kamar yang dipilih sudah terisi pada tanggal tersebut.'),
            ]);
        }
    }

    /** @param Collection<int, VillaUnit> $rooms */
    public function ensureCapacity(Collection $rooms, ?int $guests): void
    {
        if ($guests === null) {
            return;
        }

        if ($rooms->contains(fn (VillaUnit $room): bool => $room->capacity === null)) {
            throw ValidationException::withMessages(['guests' => __('Kapasitas salah satu kamar belum diatur.')]);
        }

        if ($rooms->sum('capacity') < $guests) {
            throw ValidationException::withMessages(['guests' => __('Kapasitas kamar yang dipilih tidak mencukupi jumlah tamu.')]);
        }
    }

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
            ->blocksInventory()
            ->where(function (Builder $query) use ($monthStart, $monthEnd, $checkIn, $checkOut): void {
                $query->overlapping($monthStart, $monthEnd);

                if ($checkIn !== null && $checkOut !== null) {
                    $query->orWhere(fn (Builder $range) => $range->overlapping($checkIn, $checkOut));
                }
            })
            ->with(['units:id,name', 'payment:id,reservation_id,status,paid_at'])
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

        foreach (RoomBlock::overlapping($checkIn, $checkOut)->pluck('room_id') as $id) {
            $occupied[$id] = true;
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
            $payment = $reservation->payment;
            $status = $payment !== null && $payment->status !== PaymentStatus::Paid && $payment->paid_at === null
                ? 'pending_payment'
                : 'occupied';

            for ($day = Carbon::parse($start, $month->timezone); $day->toDateString() < $end; $day->addDay()) {
                foreach ($reservation->units as $unit) {
                    $occupied[$unit->id][$day->toDateString()] = $status;
                }
            }
        }

        $blocks = RoomBlock::overlapping($monthStart, $nextMonth)
            ->whereIn('room_id', $units->pluck('id')->all())->get(['room_id', 'starts_on', 'ends_on']);
        foreach ($blocks as $block) {
            $start = max($monthStart, $block->starts_on->toDateString());
            $end = min($nextMonth, $block->ends_on->toDateString());
            for ($date = Carbon::parse($start, $month->timezone); $date->toDateString() < $end; $date->addDay()) {
                $occupied[$block->room_id][$date->toDateString()] = $staff ? 'maintenance' : 'occupied';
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
                    default => $occupied[$unit->id][$date] ?? 'available',
                };

                $days[] = ['day' => $day->day, 'date' => $date, 'status' => $status];
            }

            $trailingDays = (7 - count($days) % 7) % 7;
            $calendar[$unit->id] = array_merge($days, array_fill(0, $trailingDays, null));
        }

        return $calendar;
    }
}
