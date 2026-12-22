<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ReportService
{
    /** @return array{start_date: string, end_date: string} */
    public function period(?string $startDate = null, ?string $endDate = null): array
    {
        $today = CarbonImmutable::now(config('app.villa_timezone'));

        return [
            'start_date' => $startDate ?? $today->startOfMonth()->toDateString(),
            'end_date' => $endDate ?? $today->endOfMonth()->toDateString(),
        ];
    }

    /** @param array{start_date: string, end_date: string} $period
     * @return array{total: int, online: int, offline: int, pending: int, confirmed: int, rejected: int, cancelled: int}
     */
    public function reservationSummary(array $period): array
    {
        $rows = $this->reservations($period)
            ->selectRaw('source, status, COUNT(*) as total')
            ->groupBy('source', 'status')
            ->get();

        $summary = [
            'total' => 0, 'online' => 0, 'offline' => 0, 'pending' => 0,
            'confirmed' => 0, 'rejected' => 0, 'cancelled' => 0,
        ];

        foreach ($rows as $row) {
            $count = (int) $row->total;
            $summary['total'] += $count;

            if (in_array($row->source, ['online', 'offline'], true)) {
                $summary[$row->source] += $count;
            }

            $status = $row->status->value;
            if (array_key_exists($status, $summary)) {
                $summary[$status] += $count;
            }
        }

        return $summary;
    }

    /** @param array{start_date: string, end_date: string} $period */
    public function reservationList(array $period, bool $isAdmin): LengthAwarePaginator
    {
        $columns = ['id', 'source', 'check_in', 'check_out', 'status'];
        if ($isAdmin) {
            $columns[] = 'guest_name';
        }

        return $this->reservations($period)
            ->select($columns)
            ->with('units:id,name')
            ->orderByDesc('check_in')
            ->orderByDesc('id')
            ->paginate(15)
            ->appends($period);
    }

    /** @param array{start_date: string, end_date: string} $period
     * @return array{received_total: int, refunded_total: int, net_total: int, received_count: int, refunded_count: int, refund_pending_count: int, refund_pending_total: int, review_count: int}
     */
    public function paymentSummary(array $period): array
    {
        [$start, $end] = $this->utcBounds($period);
        $received = $this->onlinePayments()->where('paid_at', '>=', $start)->where('paid_at', '<', $end);
        $refunded = $this->onlinePayments()->where('status', PaymentStatus::Refunded->value)
            ->whereNotNull('paid_at')->where('refunded_at', '>=', $start)->where('refunded_at', '<', $end);
        $receivedTotal = (int) (clone $received)->sum('amount');
        $refundedTotal = (int) (clone $refunded)->sum('amount');
        $pending = $this->onlinePayments()->where('status', PaymentStatus::RefundPending->value);

        return [
            'received_total' => $receivedTotal,
            'refunded_total' => $refundedTotal,
            'net_total' => $receivedTotal - $refundedTotal,
            'received_count' => $received->count(),
            'refunded_count' => $refunded->count(),
            'refund_pending_count' => (clone $pending)->count(),
            'refund_pending_total' => (int) $pending->sum('amount'),
            'review_count' => $this->onlinePayments()->where('status', PaymentStatus::Review->value)->count(),
        ];
    }

    /** @param array{start_date: string, end_date: string} $period */
    public function paymentList(array $period): LengthAwarePaginator
    {
        [$start, $end] = $this->utcBounds($period);

        return $this->onlinePayments()
            ->select(['id', 'reservation_id', 'amount', 'status', 'payment_type', 'paid_at', 'refunded_at'])
            ->selectRaw('CASE WHEN paid_at >= ? AND paid_at < ? THEN 1 ELSE 0 END as received_in_period', [$start, $end])
            ->selectRaw('CASE WHEN status = ? AND paid_at IS NOT NULL AND refunded_at >= ? AND refunded_at < ? THEN 1 ELSE 0 END as refunded_in_period', [PaymentStatus::Refunded->value, $start, $end])
            ->where(function (Builder $query) use ($start, $end): void {
                $query->where(function (Builder $query) use ($start, $end): void {
                    $query->where('paid_at', '>=', $start)->where('paid_at', '<', $end);
                })->orWhere(function (Builder $query) use ($start, $end): void {
                    $query->where('status', PaymentStatus::Refunded->value)->whereNotNull('paid_at')
                        ->where('refunded_at', '>=', $start)->where('refunded_at', '<', $end);
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->appends($period);
    }

    /** @param array{start_date: string, end_date: string} $period
     * @return Builder<Reservation>
     */
    private function reservations(array $period): Builder
    {
        return Reservation::query()->whereBetween('check_in', [$period['start_date'], $period['end_date']]);
    }

    /** @return Builder<Payment> */
    private function onlinePayments(): Builder
    {
        return Payment::query()->whereHas('reservation', fn (Builder $query) => $query->where('source', 'online'));
    }

    /** @param array{start_date: string, end_date: string} $period
     * @return array{string, string}
     */
    private function utcBounds(array $period): array
    {
        $timezone = config('app.villa_timezone');

        return [
            CarbonImmutable::parse($period['start_date'], $timezone)->startOfDay()->utc()->toDateTimeString(),
            CarbonImmutable::parse($period['end_date'], $timezone)->startOfDay()->addDay()->utc()->toDateTimeString(),
        ];
    }
}
