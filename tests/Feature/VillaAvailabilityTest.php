<?php

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Models\VillaUnit;
use Illuminate\Support\Carbon;

test('visitors see availability separately for each unit without guest details', function () {
    $this->travelTo(Carbon::parse('2030-03-05 12:00', 'Asia/Makassar'));
    $first = VillaUnit::factory()->create(['number' => 1, 'name' => 'Unit 1']);
    $second = VillaUnit::factory()->create(['number' => 2, 'name' => 'Unit 2']);
    Reservation::factory()->hasAttached($first, [], 'units')->create([
        'guest_name' => 'Nama Tamu Privat',
        'check_in' => '2030-03-10',
        'check_out' => '2030-03-12',
    ]);

    $this->get(route('availability.index', ['check_in' => '2030-03-11', 'check_out' => '2030-03-13']))
        ->assertOk()
        ->assertViewHas('unavailable', [$first->id => true])
        ->assertSee('Hasil pengecekan')
        ->assertSee('Tidak tersedia')
        ->assertSee('data-date="2030-03-11" data-status="occupied"', false)
        ->assertSee('data-date="2030-03-12" data-status="available"', false)
        ->assertDontSee('Nama Tamu Privat');

    $this->get(route('availability.index', ['check_in' => '2030-03-12', 'check_out' => '2030-03-14']))
        ->assertOk()
        ->assertViewHas('unavailable', [])
        ->assertViewHas('calendar', function (array $calendar) use ($first, $second): bool {
            return collect($calendar[$first->id])->firstWhere('date', '2030-03-04')['status'] === 'past'
                && collect($calendar[$first->id])->firstWhere('date', '2030-03-11')['status'] === 'occupied'
                && collect($calendar[$second->id])->firstWhere('date', '2030-03-11')['status'] === 'available';
        });
});

test('the calendar clips stays that cross into or out of the displayed month', function () {
    $this->travelTo(Carbon::parse('2030-03-01 08:00', 'Asia/Makassar'));
    $unit = VillaUnit::factory()->create();
    Reservation::factory()->hasAttached($unit, [], 'units')->create([
        'check_in' => '2030-03-30',
        'check_out' => '2030-04-03',
    ]);

    $this->get(route('availability.index', ['month' => '2030-03']))
        ->assertOk()
        ->assertSee('data-date="2030-03-31" data-status="occupied"', false)
        ->assertDontSee('data-date="2030-04-01"', false);

    $this->get(route('availability.index', ['month' => '2030-04']))
        ->assertOk()
        ->assertSee('data-date="2030-04-01" data-status="occupied"', false)
        ->assertSee('data-date="2030-04-02" data-status="occupied"', false)
        ->assertSee('data-date="2030-04-03" data-status="available"', false);
});

test('navigating to another month preserves the availability result for the selected stay', function () {
    $this->travelTo(Carbon::parse('2030-03-05 10:00', 'Asia/Makassar'));
    $unit = VillaUnit::factory()->create();
    Reservation::factory()->hasAttached($unit, [], 'units')->create([
        'check_in' => '2030-03-10',
        'check_out' => '2030-03-12',
    ]);

    $this->get(route('availability.index', [
        'month' => '2030-04',
        'check_in' => '2030-03-11',
        'check_out' => '2030-03-13',
    ]))
        ->assertOk()
        ->assertSee('April 2030')
        ->assertViewHas('unavailable', [$unit->id => true])
        ->assertSee('data-date="2030-04-11" data-status="available"', false);
});

test('availability validates dates using the current day in Bali', function (array $dates, string $field, string $message) {
    $this->travelTo(Carbon::parse('2030-03-04 17:00:00', 'UTC'));

    $this->getJson(route('availability.index', $dates))
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field => $message]);
})->with([
    'already yesterday in Bali' => [['check_in' => '2030-03-04', 'check_out' => '2030-03-06'], 'check_in', 'Tanggal check-in tidak boleh sebelum hari ini di Bali.'],
    'same checkout' => [['check_in' => '2030-03-05', 'check_out' => '2030-03-05'], 'check_out', 'Tanggal check-out harus setelah tanggal check-in.'],
    'earlier checkout' => [['check_in' => '2030-03-06', 'check_out' => '2030-03-05'], 'check_out', 'Tanggal check-out harus setelah tanggal check-in.'],
    'invalid calendar date' => [['check_in' => '2030-02-31', 'check_out' => '2030-03-06'], 'check_in', 'Tanggal check-in tidak valid.'],
    'missing checkout' => [['check_in' => '2030-03-05'], 'check_out', 'Pilih tanggal check-out.'],
    'invalid month' => [['month' => '2030-13'], 'month', 'Bulan kalender tidak valid.'],
]);

test('today in Bali is a valid check-in date and the default month is local', function () {
    $this->travelTo(Carbon::parse('2030-02-28 17:00:00', 'UTC'));
    VillaUnit::factory()->create();

    $this->get(route('availability.index'))
        ->assertOk()
        ->assertSee('Maret 2030')
        ->assertSee('data-date="2030-03-01" data-status="available"', false);
    $this->get(route('availability.index', ['check_in' => '2030-03-01', 'check_out' => '2030-03-02']))
        ->assertOk()
        ->assertSee('Hasil pengecekan');
});

test('only the intended staff role can open its schedule and only admin sees guests', function () {
    $this->travelTo(Carbon::parse('2030-03-05 10:00', 'Asia/Makassar'));
    $unit = VillaUnit::factory()->create();
    Reservation::factory()->hasAttached($unit, [], 'units')->create([
        'guest_name' => 'Nama Khusus Admin',
        'check_in' => '2030-03-10',
        'check_out' => '2030-03-12',
    ]);

    $this->get(route('owner.schedule'))->assertRedirect(route('login'));
    $this->get(route('admin.schedule'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())->get(route('owner.schedule'))->assertForbidden();
    $this->get(route('admin.schedule'))->assertForbidden();

    $this->actingAs(User::factory()->owner()->create())
        ->get(route('owner.schedule'))
        ->assertOk()
        ->assertSee('data-date="2030-03-10" data-status="occupied"', false)
        ->assertDontSee('Nama Khusus Admin')
        ->assertDontSee('Tambah reservasi offline');

    $this->get(route('admin.schedule'))->assertForbidden();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.schedule'))
        ->assertOk()
        ->assertSee('Nama Khusus Admin')
        ->assertSee('Tambah reservasi offline');
});

test('guest counts distinguish units with sufficient, insufficient and unknown capacity', function () {
    $this->travelTo(Carbon::parse('2030-03-05 12:00', 'Asia/Makassar'));
    VillaUnit::factory()->create(['name' => 'Unit besar', 'capacity' => 4]);
    VillaUnit::factory()->create(['name' => 'Unit kecil', 'capacity' => 2]);
    VillaUnit::factory()->create(['name' => 'Unit belum diatur', 'capacity' => null]);

    $this->get(route('availability.index', [
        'check_in' => '2030-03-10',
        'check_out' => '2030-03-12',
        'guests' => 3,
    ]))
        ->assertOk()
        ->assertSee('Tersedia')
        ->assertSee('Kapasitas tidak mencukupi')
        ->assertSee('Kapasitas belum diatur')
        ->assertViewHas('guests', '3');
});

test('guest counts outside the supported range are rejected', function () {
    $this->getJson(route('availability.index', ['guests' => 0]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['guests']);
});

test('the homepage shows each room calendar without revealing who booked the room', function () {
    $this->travelTo(Carbon::parse('2030-03-05 12:00', 'Asia/Makassar'));
    $first = VillaUnit::factory()->create(['number' => 1, 'name' => 'Kamar Taman']);
    $second = VillaUnit::factory()->create(['number' => 2, 'name' => 'Kamar Teras']);
    Reservation::factory()->hasAttached($second, [], 'units')->create([
        'guest_name' => 'Tamu Teras',
        'check_in' => '2030-03-10',
        'check_out' => '2030-03-12',
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder([
            'Jadwal kamar',
            $first->name,
            'data-date="2030-03-10" data-status="available"',
            $second->name,
            'data-date="2030-03-10" data-status="occupied"',
            'data-date="2030-03-12" data-status="available"',
        ], false)
        ->assertDontSee('Tamu Teras');
});

test('an unresolved payment keeps its room locked even after the invoice deadline', function (PaymentStatus $status) {
    $this->travelTo(Carbon::parse('2030-03-05 12:00', 'Asia/Makassar'));
    $first = VillaUnit::factory()->create(['number' => 1]);
    $second = VillaUnit::factory()->create(['number' => 2]);
    $reservation = Reservation::factory()->hasAttached($first, [], 'units')->create([
        'source' => 'online',
        'check_in' => '2030-03-10',
        'check_out' => '2030-03-12',
    ]);
    $payment = Payment::factory()->for($reservation)->create([
        'status' => $status,
        'expires_at' => now()->subMinute(),
    ]);

    $this->get(route('availability.index', ['check_in' => '2030-03-10', 'check_out' => '2030-03-12']))
        ->assertOk()
        ->assertViewHas('unavailable', [$first->id => true])
        ->assertViewHas('calendar', function (array $calendar) use ($first, $second): bool {
            return collect($calendar[$first->id])->firstWhere('date', '2030-03-10')['status'] === 'pending_payment'
                && collect($calendar[$first->id])->firstWhere('date', '2030-03-12')['status'] === 'available'
                && collect($calendar[$second->id])->firstWhere('date', '2030-03-10')['status'] === 'available';
        })
        ->assertDontSee($payment->order_id);
})->with([PaymentStatus::Failed, PaymentStatus::Review, PaymentStatus::Expired, PaymentStatus::Cancelled]);
