<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use Ramsey\Uuid\Uuid;

class ReservationNotificationService
{
    /** @param list<UserRole> $roles */
    public function send(Reservation $reservation, string $event, array $roles, ?Payment $payment = null): void
    {
        $type = explode(':', $event, 2)[0];
        [$title, $message] = match ($type) {
            'review.invited' => ['Bagaimana pengalaman menginap Anda?', 'Beri nilai dan tulis ulasan publik melalui detail reservasi.'],
            'review.feedback' => ['Masukan pribadi diterima', 'Tamu mengirim masukan pribadi untuk pengelola villa.'],
            'review.published' => ['Ulasan baru diterbitkan', 'Tamu membagikan pengalaman menginapnya.'],
            'reservation.submitted' => ['Pengajuan reservasi', 'Pengajuan reservasi telah diterima.'],
            'reservation.confirmed' => ['Reservasi disetujui', 'Reservasi telah disetujui. Silakan selesaikan pembayaran sebelum batas waktu.'],
            'reservation.rejected' => ['Reservasi ditolak', 'Pengajuan reservasi telah ditolak.'],
            'reservation.cancelled' => ['Reservasi dibatalkan', 'Reservasi telah dibatalkan.'],
            'reservation.offline_updated' => ['Reservasi offline diperbarui', 'Jadwal reservasi offline telah diperbarui oleh admin.'],
            'reservation.offline_cancelled' => ['Reservasi offline dibatalkan', 'Kamar pada reservasi offline telah dilepas.'],
            'reservation.offline_confirmed' => ['Reservasi offline dikonfirmasi', 'Reservasi offline telah dikonfirmasi.'],
            'payment.paid' => ['Pembayaran terverifikasi', match (true) {
                $payment?->status === PaymentStatus::Refunded => 'Pembayaran terverifikasi dan pengembalian dana telah dikonfirmasi.',
                $reservation->status === ReservationStatus::Cancelled || $payment?->status === PaymentStatus::RefundPending => 'Pembayaran terverifikasi. Pengembalian dana diperlukan karena reservasi dibatalkan.',
                default => 'Pembayaran reservasi telah terverifikasi.',
            }],
            'payment.expired' => ['Tagihan kedaluwarsa', 'Tagihan sudah ditutup dan reservasi dibatalkan.'],
            'payment.refund_pending' => ['Refund menunggu proses', 'Pembayaran memerlukan pengembalian dana.'],
            'payment.refunded' => ['Refund selesai', 'Pengembalian dana penuh telah dikonfirmasi.'],
        };

        $recipients = User::query()
            ->where(function ($query) use ($reservation, $roles): void {
                $staffRoles = array_values(array_filter($roles, fn (UserRole $role): bool => $role !== UserRole::User));
                $query->whereIn('role', array_map(fn (UserRole $role): string => $role->value, $staffRoles));

                if (in_array(UserRole::User, $roles, true) && $reservation->source === 'online') {
                    $query->orWhere(function ($customer) use ($reservation): void {
                        $customer->where('role', UserRole::User->value)->whereKey($reservation->created_by);
                    });
                }
            })->get();

        $data = [
            'title' => $title,
            'message' => $message,
            'reservation_id' => (int) $reservation->getKey(),
            'category' => str_starts_with($type, 'review.') ? 'review' : (str_starts_with($type, 'payment.') ? 'payment' : 'reservation'),
            'check_in' => $reservation->check_in->toDateString(),
        ];

        if ($event === 'reservation.confirmed' && $payment !== null) {
            $data['expires_at'] = $payment->expires_at->setTimezone(config('app.villa_timezone'))->toIso8601String();
            $data['message'] .= ' Batas pembayaran '.$payment->expires_at->setTimezone(config('app.villa_timezone'))->format('d-m-Y H:i').' WITA.';
        }

        foreach ($recipients as $recipient) {
            $recipientData = $data;

            if ($event === 'reservation.confirmed' && $recipient->isOwner()) {
                $recipientData['message'] = 'Reservasi online telah disetujui. Kamar terkunci sambil menunggu pembayaran.';
            }

            $id = Uuid::uuid5(Uuid::NAMESPACE_URL, 'villa:reservation:'.$reservation->id.':'.$event.':user:'.$recipient->id)->toString();

            $recipient->notifications()->firstOrCreate(['id' => $id], [
                'type' => $type,
                'data' => $recipientData,
            ]);
        }
    }
}
