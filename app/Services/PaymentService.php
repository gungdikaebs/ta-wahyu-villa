<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        private VillaAvailability $availability,
        private MidtransGateway $gateway,
        private ReservationNotificationService $notifications,
    ) {}

    public function createInvoice(Reservation $reservation): void
    {
        $reservation->payment()->create([
            'order_id' => 'WVC-'.Str::ulid(),
            'amount' => $reservation->total_amount,
            'status' => PaymentStatus::Unpaid,
            'expires_at' => now()->addHours(2),
        ]);
    }

    public function checkout(Reservation $reservation, User $customer): string
    {
        $url = $this->locked($reservation, function (Reservation $current, Payment $payment) use ($customer): ?string {
            abort_unless($customer->isUser() && $current->belongsToCustomer($customer), 404);

            if ($current->status !== ReservationStatus::Confirmed) {
                return null;
            }

            $this->reconcileLocked($current, $payment);

            if (! $payment->canCheckout()) {
                return null;
            }

            if ($payment->redirect_url === null) {
                $session = $this->gateway->create(
                    $payment->order_id,
                    $payment->amount,
                    $payment->expires_at,
                    route('reservations.show', $current),
                );

                $payment->update(['snap_token' => $session['token'], 'redirect_url' => $session['redirect_url']]);
            }

            return $payment->canCheckout() ? $payment->redirect_url : null;
        });

        if ($url === null) {
            throw ValidationException::withMessages(['payment' => 'Pembayaran tidak tersedia. Periksa kembali status dan batas waktu tagihan.']);
        }

        return $url;
    }

    public function refresh(Payment $payment, bool $fromNotification = false): void
    {
        $this->locked($payment->reservation, function (Reservation $reservation, Payment $current) use ($fromNotification): void {
            $this->reconcileLocked($reservation, $current, $fromNotification);
        });
    }

    /** @param array<string, mixed> $payload */
    public function handleNotification(array $payload): void
    {
        abort_unless($this->gateway->verifyNotification($payload), 403);

        $payment = Payment::query()->where('order_id', $payload['order_id'])->firstOrFail();
        abort_unless($this->parseAmount($payload['gross_amount']) === $payment->amount, 422);

        $this->refresh($payment, true);
    }

    // Caller holds the same room and reservation locks used by all payment operations.
    public function cancelForReservation(Reservation $reservation): void
    {
        $payment = $reservation->payment()->lockForUpdate()->first();

        if ($payment === null) {
            return;
        }

        $previousStatus = $payment->status;
        $wasPaid = $payment->paid_at !== null;
        $this->cancelPayment($reservation, $payment);
        $this->notifyPaymentChanges($reservation, $payment, $previousStatus, $wasPaid);
    }

    private function cancelPayment(Reservation $reservation, Payment $payment): void
    {
        if ($payment->status === PaymentStatus::Paid) {
            $payment->update(['status' => PaymentStatus::RefundPending]);

            return;
        }

        $this->sync($reservation, $payment);

        if ($payment->status === PaymentStatus::Paid) {
            $payment->update(['status' => PaymentStatus::RefundPending]);

            return;
        }

        if (in_array($payment->status, [PaymentStatus::RefundPending, PaymentStatus::Refunded, PaymentStatus::Expired], true)) {
            return;
        }

        if (! $this->closeUnpaid($reservation, $payment, false)) {
            if ($payment->status === PaymentStatus::Paid) {
                $payment->update(['status' => PaymentStatus::RefundPending]);

                return;
            }

            if (in_array($payment->status, [PaymentStatus::RefundPending, PaymentStatus::Refunded], true)) {
                return;
            }

            throw new MidtransException('Transaksi pembayaran masih perlu diverifikasi.');
        }

        $payment->update(['status' => PaymentStatus::Cancelled]);
    }

    public function refund(Payment $payment, User $admin): void
    {
        abort_unless($admin->isAdmin(), 403);

        $this->locked($payment->reservation, function (Reservation $reservation, Payment $current) use ($admin): void {
            $this->sync($reservation, $current);

            if ($current->status === PaymentStatus::Refunded && $reservation->status === ReservationStatus::Cancelled) {
                return;
            }

            $this->ensureRefundEligible($reservation, $current);

            if (! $current->canRefundViaMidtrans()) {
                throw ValidationException::withMessages(['payment' => 'Metode pembayaran ini memerlukan refund manual oleh admin.']);
            }

            if ($current->refundSubmitted()) {
                return;
            }

            $refundKey = 'RF-'.$current->order_id;
            $this->gateway->refund($current->transaction_id ?? $current->order_id, $current->amount, $refundKey);
            $current->update([
                'refund_requested_at' => now(),
                'refund_method' => 'midtrans',
                'refund_reference' => $refundKey,
                'refunded_by' => $admin->id,
            ]);
            // Keep the acknowledged request even if its immediate status lookup is unavailable.
            // Subsequent webhook or scheduler reconciliation will confirm the bank result.
            try {
                $this->sync($reservation, $current);
            } catch (MidtransException) {
                // Do not submit a second refund with a new reference.
            }
        });
    }

    public function recordManualRefund(Payment $payment, User $admin, string $reference): void
    {
        abort_unless($admin->isAdmin(), 403);

        $this->locked($payment->reservation, function (Reservation $reservation, Payment $current) use ($admin, $reference): void {
            $this->sync($reservation, $current);
            $this->ensureRefundEligible($reservation, $current);

            if ($current->payment_type === null || $current->canRefundViaMidtrans() || $current->refundSubmitted()) {
                throw ValidationException::withMessages(['payment' => 'Refund manual tidak tersedia untuk transaksi ini.']);
            }

            $current->update([
                'status' => PaymentStatus::Refunded,
                'refund_method' => 'manual',
                'refund_reference' => $reference,
                'refund_requested_at' => now(),
                'refunded_at' => now(),
                'refunded_by' => $admin->id,
            ]);
        });
    }

    private function ensureRefundEligible(Reservation $reservation, Payment $payment): void
    {
        if ($reservation->status !== ReservationStatus::Cancelled || $payment->status !== PaymentStatus::RefundPending || $payment->paid_at === null || $payment->transaction_id === null) {
            throw ValidationException::withMessages(['payment' => 'Pengembalian penuh hanya tersedia untuk pembayaran reservasi yang telah dibatalkan.']);
        }
    }

    private function reconcileLocked(Reservation $reservation, Payment $payment, bool $force = false): void
    {
        $this->sync($reservation, $payment, $force);

        if ($reservation->status !== ReservationStatus::Confirmed
            || ! in_array($payment->status, [PaymentStatus::Unpaid, PaymentStatus::Pending, PaymentStatus::Failed, PaymentStatus::Review, PaymentStatus::Expired, PaymentStatus::Cancelled], true)) {
            return;
        }

        if ($payment->expires_at->isFuture()
            && ! in_array($payment->status, [PaymentStatus::Expired, PaymentStatus::Cancelled], true)) {
            return;
        }

        if ($this->closeUnpaid($reservation, $payment, true)) {
            $payment->update(['status' => PaymentStatus::Expired]);
            $reservation->update(['status' => ReservationStatus::Cancelled]);
        }
    }

    /**
     * A 404 before the customer selects a payment channel does not close their Snap session.
     */
    private function closeUnpaid(Reservation $reservation, Payment $payment, bool $expiry): bool
    {
        if ($payment->snap_token === null && $payment->paid_at === null && $payment->status === PaymentStatus::Unpaid) {
            return true;
        }

        if ($payment->paid_at !== null || $payment->status === PaymentStatus::Review) {
            return false;
        }

        if ($payment->status === PaymentStatus::Expired) {
            return true;
        }

        if ($payment->status === PaymentStatus::Pending) {
            try {
                if ($expiry) {
                    $this->gateway->expire($payment->order_id);
                } else {
                    $this->gateway->cancel($payment->order_id);
                }
            } catch (MidtransException) {
                // A payment can settle while the close request is in flight.
            }

            $this->sync($reservation, $payment);

            if ($payment->status === PaymentStatus::Expired) {
                return true;
            }

            if (! in_array($payment->status, [PaymentStatus::Cancelled, PaymentStatus::Failed, PaymentStatus::Unpaid], true)) {
                return false;
            }
        }

        if ($payment->snap_token === null) {
            return false;
        }

        $closed = $this->gateway->cancelSession($payment->snap_token);
        $remote = $this->sync($reservation, $payment);

        if ($payment->status === PaymentStatus::Expired && $payment->paid_at === null) {
            return true;
        }

        if (! in_array($payment->status, [PaymentStatus::Unpaid, PaymentStatus::Failed, PaymentStatus::Cancelled], true) || $payment->paid_at !== null) {
            return false;
        }

        // After blanket expiry a short grace period allows in-flight updates to settle.
        return $closed || ($expiry && now()->greaterThanOrEqualTo($payment->expires_at->addMinutes(2))
            && ($remote === null || in_array($remote['transaction_status'], ['deny', 'failure', 'cancel'], true)));
    }

    /**
     * The provider is the source of truth, including when a webhook arrives.
     *
     * @return array<string, mixed>|null
     */
    private function sync(Reservation $reservation, Payment $payment, bool $force = false): ?array
    {
        if (! $force && $payment->snap_token === null && $payment->transaction_id === null
            && $payment->status === PaymentStatus::Unpaid && $payment->paid_at === null) {
            return null;
        }

        $remote = $this->gateway->getStatus($payment->transaction_id ?? $payment->order_id);

        if ($remote === null) {
            if ($force || $payment->transaction_id !== null || $payment->paid_at !== null) {
                throw new MidtransException('Transaksi belum dapat ditemukan untuk verifikasi Midtrans.');
            }

            return null;
        }

        if (($remote['order_id'] ?? null) !== $payment->order_id
            || $this->parseAmount($remote['gross_amount'] ?? null) !== $payment->amount
            || (isset($remote['currency']) && $remote['currency'] !== 'IDR')
            || ! is_string($remote['transaction_id'] ?? null) || $remote['transaction_id'] === '' || mb_strlen($remote['transaction_id']) > 128) {
            throw new MidtransException('Identitas atau nominal dari Midtrans tidak sesuai tagihan.');
        }

        if (isset($remote['payment_type']) && (! is_string($remote['payment_type']) || mb_strlen($remote['payment_type']) > 50)) {
            throw new MidtransException('Metode pembayaran dari Midtrans tidak valid.');
        }

        $state = $remote['transaction_status'];
        $fraud = $remote['fraud_status'] ?? null;
        $success = ($state === 'settlement' && ($fraud === 'accept' || $fraud === null))
            || ($state === 'capture' && $fraud === 'accept');

        if ($success && (string) $remote['status_code'] === '200') {
            if ($payment->transaction_id !== null && $payment->transaction_id !== $remote['transaction_id']) {
                throw new MidtransException('ID pembayaran tidak cocok.');
            }

            if ($payment->status === PaymentStatus::Refunded || $payment->status === PaymentStatus::RefundPending || $payment->refundSubmitted()) {
                if ($payment->transaction_id === null || $payment->paid_at === null) {
                    $payment->update([
                        'transaction_id' => $remote['transaction_id'],
                        'payment_type' => $remote['payment_type'] ?? $payment->payment_type,
                        'paid_at' => $payment->paid_at ?? $this->paidAt($remote),
                    ]);
                }

                return $remote;
            }

            $payment->update([
                'transaction_id' => $remote['transaction_id'],
                'payment_type' => $remote['payment_type'] ?? null,
                'paid_at' => $payment->paid_at ?? $this->paidAt($remote),
                'status' => $reservation->status === ReservationStatus::Confirmed ? PaymentStatus::Paid : PaymentStatus::RefundPending,
            ]);

            return $remote;
        }

        if (in_array($state, ['refund', 'partial_refund'], true)) {
            $this->applyRefundStatus($payment, $remote);

            return $remote;
        }

        // Ignore unsuccessful attempts received after the order already succeeded.
        if ($payment->paid_at !== null || in_array($payment->status, [PaymentStatus::Refunded, PaymentStatus::RefundPending], true)) {
            return $remote;
        }

        if ($reservation->status === ReservationStatus::Cancelled && in_array($payment->status, [PaymentStatus::Expired, PaymentStatus::Cancelled], true)) {
            return $remote;
        }

        $status = match ($state) {
            'pending' => PaymentStatus::Pending,
            'deny', 'failure' => PaymentStatus::Failed,
            'expire' => PaymentStatus::Expired,
            'cancel' => PaymentStatus::Cancelled,
            'capture', 'settlement', 'authorize' => PaymentStatus::Review,
            default => throw new MidtransException('Status transaksi Midtrans perlu diperiksa.'),
        };

        $payment->update(['status' => $status, 'payment_type' => $remote['payment_type'] ?? $payment->payment_type]);

        return $remote;
    }

    /** @param array<string, mixed> $remote */
    private function applyRefundStatus(Payment $payment, array $remote): void
    {
        if ($payment->status === PaymentStatus::Refunded) {
            return;
        }

        if ($payment->transaction_id !== null && $payment->transaction_id !== $remote['transaction_id']) {
            throw new MidtransException('ID transaksi refund tidak cocok.');
        }

        $full = $remote['transaction_status'] === 'refund'
            && $this->parseAmount($remote['refund_amount'] ?? null) === $payment->amount;
        $confirmed = 0;
        $seen = [];

        foreach (($remote['refunds'] ?? []) as $refund) {
            if (! is_array($refund) || empty($refund['bank_confirmed_at'])) {
                continue;
            }

            $id = $refund['refund_chargeback_id'] ?? $refund['refund_key'] ?? null;

            if (! is_scalar($id) || (string) $id === '' || isset($seen[(string) $id])) {
                continue;
            }

            $seen[(string) $id] = true;
            $confirmed += $this->parseAmount($refund['refund_amount'] ?? null) ?? 0;
        }

        $payment->update([
            'transaction_id' => $remote['transaction_id'],
            'payment_type' => $remote['payment_type'] ?? $payment->payment_type,
            'paid_at' => $payment->paid_at ?? $this->paidAt($remote),
            'status' => ! $full ? PaymentStatus::Review : ($confirmed === $payment->amount ? PaymentStatus::Refunded : PaymentStatus::RefundPending),
            'refund_method' => 'midtrans',
            'refund_requested_at' => $payment->refund_requested_at ?? now(),
            'refunded_at' => $full && $confirmed === $payment->amount ? now() : null,
        ]);
    }

    /** @param array<string, mixed> $remote */
    private function paidAt(array $remote): CarbonImmutable
    {
        $value = $remote['settlement_time'] ?? null;

        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', $value)) {
            try {
                $time = CarbonImmutable::createFromFormat('Y-m-d H:i:s', $value, 'Asia/Jakarta');

                if ($time !== null && $time->format('Y-m-d H:i:s') === $value) {
                    return $time->utc();
                }
            } catch (\InvalidArgumentException) {
                // Fall back to the time the authenticated status was verified.
            }
        }

        return now()->toImmutable();
    }

    private function parseAmount(mixed $value): ?int
    {
        if ((! is_string($value) && ! is_int($value)) || ! preg_match('/^[0-9]{1,10}(?:\.0{1,2})?$/D', (string) $value)) {
            return null;
        }

        return (int) $value;
    }

    private function notifyPaymentChanges(Reservation $reservation, Payment $payment, PaymentStatus $previousStatus, bool $wasPaid): void
    {
        $roles = [UserRole::User, UserRole::Admin, UserRole::Owner];

        if (! $wasPaid && $payment->paid_at !== null && in_array($payment->status, [PaymentStatus::Paid, PaymentStatus::RefundPending, PaymentStatus::Refunded], true)) {
            $this->notifications->send($reservation, 'payment.paid', $roles, $payment);
        }

        if ($previousStatus !== $payment->status) {
            if ($payment->status === PaymentStatus::RefundPending) {
                $this->notifications->send($reservation, 'payment.refund_pending', $roles);
            }

            if ($payment->status === PaymentStatus::Refunded && $payment->refunded_at !== null) {
                $this->notifications->send($reservation, 'payment.refunded', $roles);
            }
        }
    }

    private function locked(Reservation $reservation, Closure $operation): mixed
    {
        $roomIds = $reservation->units()->pluck('villa_units.id')->map(fn ($id): int => (int) $id)->all();

        return DB::transaction(function () use ($reservation, $roomIds, $operation): mixed {
            $this->availability->lockRooms($roomIds);
            $current = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);
            $payment = $current->payment()->lockForUpdate()->first();

            if ($payment === null) {
                throw ValidationException::withMessages(['payment' => 'Tagihan belum tersedia untuk reservasi ini.']);
            }

            $payment->setRelation('reservation', $current);

            $previousStatus = $payment->status;
            $wasPaid = $payment->paid_at !== null;
            $previousReservationStatus = $current->status;
            $result = $operation($current, $payment);

            $this->notifyPaymentChanges($current, $payment, $previousStatus, $wasPaid);

            if ($previousReservationStatus === ReservationStatus::Confirmed
                && $current->status === ReservationStatus::Cancelled
                && $payment->status === PaymentStatus::Expired
                && $payment->paid_at === null) {
                $this->notifications->send($current, 'payment.expired', [UserRole::User, UserRole::Admin]);
                $this->notifications->send($current, 'reservation.cancelled', [UserRole::Owner]);
            }

            return $result;
        });
    }
}
