<?php

namespace App\Actions;

use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Reservation;
use App\Models\User;
use App\Services\ReservationNotificationService;
use App\Services\VillaAvailability;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CorrectOfflineReservation
{
    public function __construct(
        private VillaAvailability $availability,
        private ReservationNotificationService $notifications,
    ) {}

    /** @param array{guest_name:string, check_in:string, check_out:string, unit_ids:list<int|string>}|null $changes */
    public function handle(User $admin, Reservation $reservation, int $version, ?array $changes): void
    {
        abort_unless($admin->isAdmin() && $reservation->source === 'offline', 403);
        $previous = $reservation->units()->pluck('villa_units.id')->map(fn ($id) => (int) $id)->all();
        $selected = $changes === null ? [] : array_map('intval', $changes['unit_ids']);

        DB::transaction(function () use ($admin, $reservation, $version, $changes, $previous, $selected): void {
            $this->availability->lockRooms(array_values(array_unique(array_merge($previous, $selected))));
            $stay = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);
            abort_unless($stay->source === 'offline' && ! $stay->payment()->exists(), 403);

            if ((int) $stay->schedule_version !== $version || $stay->status !== ReservationStatus::Confirmed) {
                throw ValidationException::withMessages(['version' => 'Data reservasi sudah berubah. Muat ulang halaman untuk melihat jadwal terbaru.']);
            }

            $today = today(config('app.villa_timezone'))->toDateString();
            if ($stay->check_in->toDateString() < $today || ($changes !== null && $changes['check_in'] < $today)) {
                throw ValidationException::withMessages(['check_in' => 'Reservasi offline hanya dapat dikoreksi atau dibatalkan hingga hari check-in WITA.']);
            }

            if ($changes === null) {
                $stay->status = ReservationStatus::Cancelled;
                $event = 'reservation.offline_cancelled';
            } else {
                if ($stay->guest_name === $changes['guest_name']
                    && $stay->check_in->toDateString() === $changes['check_in']
                    && $stay->check_out->toDateString() === $changes['check_out']
                    && ! array_diff($previous, $selected) && ! array_diff($selected, $previous)) {
                    throw ValidationException::withMessages(['version' => 'Belum ada perubahan pada reservasi offline.']);
                }

                $this->availability->ensureAvailable($selected, $changes['check_in'], $changes['check_out'], $stay->id);
                $stay->guest_name = $changes['guest_name'];
                $stay->check_in = $changes['check_in'];
                $stay->check_out = $changes['check_out'];
                $stay->units()->sync($selected);
                $event = 'reservation.offline_updated';
            }

            $stay->schedule_version++;
            $stay->schedule_changed_by = $admin->id;
            $stay->save();
            $this->notifications->send($stay, $event.':'.$stay->schedule_version, [UserRole::Owner]);
        }, attempts: 3);
    }
}
