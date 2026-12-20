<?php

namespace Database\Factories;

use App\Enums\ReservationStatus;
use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Payment> */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reservation_id' => Reservation::factory()->state(['source' => 'online', 'status' => ReservationStatus::Confirmed, 'total_amount' => 1200000]),
            'order_id' => 'WVC-'.Str::ulid(),
            'amount' => 1200000,
            'expires_at' => now()->addHours(2),
        ];
    }
}
