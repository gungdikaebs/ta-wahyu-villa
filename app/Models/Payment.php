<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['reservation_id', 'order_id', 'amount', 'status', 'expires_at', 'snap_token', 'redirect_url', 'transaction_id', 'payment_type', 'paid_at', 'refund_requested_at', 'refunded_at', 'refund_method', 'refund_reference', 'refunded_by'])]
#[Hidden(['snap_token', 'redirect_url'])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    protected $attributes = ['status' => 'unpaid'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'status' => PaymentStatus::class,
            'expires_at' => 'immutable_datetime',
            'snap_token' => 'encrypted',
            'redirect_url' => 'encrypted',
            'paid_at' => 'immutable_datetime',
            'refund_requested_at' => 'immutable_datetime',
            'refunded_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Reservation, $this> */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function canCheckout(): bool
    {
        return $this->status->canPay()
            && $this->expires_at->isFuture()
            && $this->reservation->status === ReservationStatus::Confirmed;
    }

    public function refundSubmitted(): bool
    {
        return $this->refund_method !== null && $this->refund_requested_at !== null;
    }

    public function canRefundViaMidtrans(): bool
    {
        return in_array($this->payment_type, ['credit_card', 'gopay', 'shopeepay', 'dana', 'ovo', 'qris', 'kredivo', 'akulaku'], true);
    }
}
