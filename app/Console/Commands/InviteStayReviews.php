<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\Reservation;
use App\Services\ReservationNotificationService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('app:invite-stay-reviews')]
#[Description('Kirim undangan ulasan setelah hari check-out di Bali')]
class InviteStayReviews extends Command
{
    public function handle(ReservationNotificationService $notifications): int
    {
        Reservation::awaitingPublicReview()
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')->from('notifications')->where('type', 'review.invited')
                    ->whereColumn('notifiable_id', 'reservations.created_by')
                    ->whereColumn('data->reservation_id', 'reservations.id');
            })
            ->chunkById(100, function ($reservations) use ($notifications): void {
                foreach ($reservations as $reservation) {
                    DB::transaction(function () use ($reservation, $notifications): void {
                        $stay = Reservation::awaitingPublicReview()
                            ->lockForUpdate()->find($reservation->id);

                        if ($stay) {
                            $notifications->send($stay, 'review.invited', [UserRole::User]);
                        }
                    });
                }
            });

        return self::SUCCESS;
    }
}
