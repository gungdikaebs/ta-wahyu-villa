<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Unpaid = 'unpaid';
    case Pending = 'pending';
    case Failed = 'failed';
    case Paid = 'paid';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case RefundPending = 'refund_pending';
    case Refunded = 'refunded';
    case Review = 'review';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Belum bayar',
            self::Pending => 'Menunggu pembayaran',
            self::Failed => 'Pembayaran gagal',
            self::Paid => 'Lunas',
            self::Expired => 'Kedaluwarsa',
            self::Cancelled => 'Dibatalkan',
            self::RefundPending => 'Menunggu refund',
            self::Refunded => 'Refund terkonfirmasi',
            self::Review => 'Perlu pemeriksaan',
        };
    }

    public function canPay(): bool
    {
        return in_array($this, [self::Unpaid, self::Pending, self::Failed], true);
    }
}
