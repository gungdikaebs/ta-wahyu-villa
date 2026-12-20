<?php

namespace App\Console\Commands;

use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('app:reconcile-payments')]
#[Description('Verifikasi status Midtrans dan lepas kamar setelah tagihan kedaluwarsa dipastikan tidak dibayar')]
class ReconcilePayments extends Command
{
    public function handle(PaymentService $payments): int
    {
        $failures = 0;

        Payment::query()
            ->where(function ($query): void {
                $query->where(function ($active): void {
                    $active->whereHas('reservation', fn ($reservation) => $reservation->where('status', ReservationStatus::Confirmed))
                        ->whereIn('status', [
                            PaymentStatus::Unpaid, PaymentStatus::Pending, PaymentStatus::Failed,
                            PaymentStatus::Review, PaymentStatus::Expired, PaymentStatus::Cancelled,
                        ])
                        ->where(function ($due): void {
                            $due->where('expires_at', '<=', now())->orWhereNotNull('snap_token');
                        });
                })->orWhere(function ($recentlyClosed): void {
                    $recentlyClosed->whereHas('reservation', fn ($reservation) => $reservation->where('status', ReservationStatus::Cancelled))
                        ->whereIn('status', [PaymentStatus::Expired, PaymentStatus::Cancelled])
                        ->whereNotNull('snap_token')
                        ->where('expires_at', '>=', now()->subHours(24));
                })->orWhere(function ($refund): void {
                    $refund->where('status', PaymentStatus::RefundPending)
                        ->where('refund_method', 'midtrans')->whereNotNull('refund_requested_at');
                });
            })
            ->chunkById(25, function ($batch) use ($payments, &$failures): void {
                foreach ($batch as $payment) {
                    try {
                        $payments->refresh($payment);
                    } catch (Throwable) {
                        $failures++;
                        $this->warn('Pembayaran #'.$payment->id.' belum dapat diverifikasi.');
                    }
                }
            });

        return $failures === 0 ? self::SUCCESS : self::FAILURE;
    }
}
