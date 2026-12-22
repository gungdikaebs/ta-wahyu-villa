<?php

namespace App\Actions;

use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Reservation;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\ReservationNotificationService;
use App\Services\ReservationQuote;
use App\Services\VillaAvailability;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateOnlineReservationStatus
{
    public function __construct(
        private VillaAvailability $availability,
        private PaymentService $payments,
        private ReservationQuote $quote,
        private ReservationNotificationService $notifications,
    ) {}

    public function handle(Reservation $reservation, ReservationStatus $target, ?User $customer = null): void
    {
        $roomIds = $reservation->units()->pluck('villa_units.id')->map(fn ($id): int => (int) $id)->all();

        DB::transaction(function () use ($reservation, $roomIds, $target, $customer): void {
            $rooms = $this->availability->lockRooms($roomIds);
            $current = Reservation::query()->lockForUpdate()->findOrFail($reservation->getKey());

            if ($current->source !== 'online') {
                throw ValidationException::withMessages(['status' => 'Perubahan status hanya tersedia untuk reservasi online.']);
            }

            if ($customer !== null) {
                abort_unless($customer->isUser() && $current->belongsToCustomer($customer), 404);

                if ($target !== ReservationStatus::Cancelled || ! $current->canBeCancelledByCustomer()) {
                    throw ValidationException::withMessages([
                        'status' => 'Pembatalan mandiri hanya tersedia untuk reservasi aktif paling lambat H-3 sebelum check-in (waktu Bali).',
                    ]);
                }
            } else {
                $allowed = match ($current->status) {
                    ReservationStatus::Pending => [ReservationStatus::Confirmed, ReservationStatus::Rejected],
                    ReservationStatus::Confirmed => [ReservationStatus::Cancelled],
                    default => [],
                };

                if (! in_array($target, $allowed, true)) {
                    throw ValidationException::withMessages(['status' => 'Perubahan status ini tidak lagi tersedia. Muat ulang detail reservasi.']);
                }
            }

            if ($target === ReservationStatus::Confirmed) {
                if ($rooms->isEmpty()) {
                    throw ValidationException::withMessages(['unit_ids' => 'Reservasi tidak memiliki kamar yang dapat disetujui.']);
                }

                $checkIn = $current->check_in->toDateString();

                if ($checkIn < today(config('app.villa_timezone'))->toDateString()) {
                    throw ValidationException::withMessages(['check_in' => 'Tanggal check-in sudah berlalu.']);
                }

                $this->availability->ensureCapacity($rooms, $current->guests);
                $this->availability->ensureAvailable($roomIds, $checkIn, $current->check_out->toDateString());

                if ($current->total_amount === null || $current->total_amount <= 0) {
                    $this->quote->store($current, $rooms);
                }

                $this->payments->createInvoice($current);
            }

            if ($target === ReservationStatus::Cancelled) {
                $this->payments->cancelForReservation($current);
            }

            $current->update(['status' => $target]);

            match ($target) {
                ReservationStatus::Confirmed => $this->notifications->send($current, 'reservation.confirmed', [UserRole::User, UserRole::Owner], $current->payment()->firstOrFail()),
                ReservationStatus::Rejected => $this->notifications->send($current, 'reservation.rejected', [UserRole::User]),
                ReservationStatus::Cancelled => $this->notifications->send($current, 'reservation.cancelled', [UserRole::User, UserRole::Admin, UserRole::Owner]),
                default => null,
            };
        });
    }
}
