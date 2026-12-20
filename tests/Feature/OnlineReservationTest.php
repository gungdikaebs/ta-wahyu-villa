<?php

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\User;
use App\Models\VillaUnit;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2030-03-05 12:00', 'Asia/Makassar'));
});

test('a pending customer booking for two rooms stays available and appears only for its owner', function () {
    $first = VillaUnit::factory()->create(['number' => 1, 'name' => 'Kamar Melati', 'capacity' => 2]);
    $second = VillaUnit::factory()->create(['number' => 2, 'name' => 'Kamar Kenanga', 'capacity' => 2]);
    $customer = User::factory()->create(['name' => 'Tamu Pengaju Rahasia']);
    $other = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $dates = ['check_in' => '2030-03-10', 'check_out' => '2030-03-12'];
    $payload = $dates + ['unit_ids' => [$second->id, $first->id], 'guests' => '4'];

    $this->get(route('availability.index', $dates + ['guests' => 4]))
        ->assertOk()
        ->assertSee(route('reservations.create', $dates + ['guests' => 4]));

    $this->get(route('reservations.create', $dates))->assertRedirect(route('login'));

    $this->actingAs($customer)->get(route('reservations.create', $dates + ['guests' => 4]))
        ->assertOk()
        ->assertSee($first->name)
        ->assertSee($second->name)
        ->assertViewHas('unavailable', []);

    $this->post(route('reservations.store'), $payload + [
        'created_by' => $other->id,
        'source' => 'offline',
        'guest_name' => 'Nama palsu',
        'status' => 'confirmed',
    ])->assertSessionHasNoErrors();

    $reservation = Reservation::query()->sole();
    expect($reservation->status)->toBe(ReservationStatus::Pending);
    $this->assertDatabaseHas('reservations', [
        'id' => $reservation->id,
        'created_by' => $customer->id,
        'source' => 'online',
        'guest_name' => $customer->name,
        'guests' => 4,
        'status' => 'pending',
    ]);
    $this->assertDatabaseCount('reservation_villa_unit', 2);

    $this->get(route('reservations.show', $reservation))
        ->assertOk()
        ->assertSee('Menunggu konfirmasi');
    $this->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('recentReservations', fn ($reservations): bool => $reservations->pluck('id')->all() === [$reservation->id]);
    $this->get(route('reservations.index'))
        ->assertOk()
        ->assertViewHas('reservations', fn ($reservations): bool => $reservations->pluck('id')->all() === [$reservation->id]);

    $this->actingAs($other)->get(route('reservations.show', $reservation))->assertNotFound();
    $this->get(route('reservations.index'))->assertOk()->assertViewHas('reservations', fn ($reservations): bool => $reservations->isEmpty());

    $this->get(route('availability.index', $dates))->assertOk()->assertViewHas('unavailable', [])->assertDontSee($customer->name);

    $this->actingAs($admin)->get(route('admin.reservations.index', ['status' => 'pending']))
        ->assertOk()
        ->assertSee($customer->name);

    $this->post(route('admin.reservations.status', $reservation), ['status' => 'confirmed'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.reservations.show', $reservation));

    $this->assertDatabaseHas('reservations', ['id' => $reservation->id, 'status' => 'confirmed']);
    $this->get(route('availability.index', $dates))->assertOk()->assertViewHas('unavailable', [$first->id => true, $second->id => true])
        ->assertSee('data-date="2030-03-10" data-status="pending_payment"', false)
        ->assertSee('Menunggu pembayaran (terkunci)')
        ->assertDontSee($customer->name);
    $this->get(route('home'))->assertOk()
        ->assertSee('data-date="2030-03-10" data-status="pending_payment"', false)
        ->assertDontSee($customer->name);
    $this->get(route('admin.schedule'))->assertOk()
        ->assertSee('data-date="2030-03-10" data-status="pending_payment"', false);
    $this->actingAs(User::factory()->owner()->create())->get(route('owner.schedule', ['month' => '2030-03']))
        ->assertOk()->assertSee('data-date="2030-03-10" data-status="pending_payment"', false)->assertDontSee($customer->name);
});

test('overlapping pending bookings can coexist but only the first approval succeeds until cancellation', function () {
    $room = VillaUnit::factory()->create();
    $admin = User::factory()->admin()->create();
    $dates = ['check_in' => '2030-03-10', 'check_out' => '2030-03-12'];
    $payload = $dates + ['unit_ids' => [$room->id]];

    foreach ([User::factory()->create(), User::factory()->create()] as $customer) {
        $this->actingAs($customer)->post(route('reservations.store'), $payload)->assertSessionHasNoErrors();
    }

    [$first, $second] = Reservation::query()->orderBy('id')->get()->all();
    $this->actingAs($admin)->post(route('admin.reservations.status', $first), ['status' => 'confirmed'])->assertSessionHasNoErrors();
    $this->from(route('admin.reservations.show', $second))
        ->post(route('admin.reservations.status', $second), ['status' => 'confirmed'])
        ->assertSessionHasErrors('unit_ids');
    $this->assertDatabaseHas('reservations', ['id' => $second->id, 'status' => 'pending']);
    $this->postJson(route('admin.reservations.status', $first), ['status' => 'confirmed'])
        ->assertUnprocessable()->assertJsonValidationErrors('status');

    $this->post(route('admin.reservations.status', $first), ['status' => 'cancelled'])->assertSessionHasNoErrors();
    $this->get(route('availability.index', $dates))->assertViewHas('unavailable', []);
    $this->post(route('admin.reservations.status', $second), ['status' => 'confirmed'])->assertSessionHasNoErrors();
    $this->postJson(route('admin.reservations.status', $first), ['status' => 'confirmed'])
        ->assertUnprocessable()->assertJsonValidationErrors('status');
    $this->assertDatabaseHas('reservations', ['id' => $first->id, 'status' => 'cancelled']);
    $this->assertDatabaseHas('reservations', ['id' => $second->id, 'status' => 'confirmed']);
});

test('offline bookings compete with confirmations and block both room booking submissions atomically', function () {
    $first = VillaUnit::factory()->create();
    $second = VillaUnit::factory()->create();
    $customer = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $dates = ['check_in' => '2030-03-10', 'check_out' => '2030-03-12'];
    $payload = $dates + ['unit_ids' => [$first->id, $second->id]];

    $this->actingAs($customer)->post(route('reservations.store'), $payload)->assertSessionHasNoErrors();
    $pending = Reservation::query()->sole();

    $this->actingAs($admin)->post(route('admin.offline-reservations.store'), $dates + [
        'guest_name' => 'Tamu Offline',
        'unit_ids' => [$second->id],
    ])->assertSessionHasNoErrors();
    $offline = Reservation::query()->where('source', 'offline')->sole();
    expect($offline->status)->toBe(ReservationStatus::Confirmed);

    $this->postJson(route('admin.reservations.status', $pending), ['status' => 'confirmed'])
        ->assertUnprocessable()->assertJsonValidationErrors('unit_ids');
    $this->assertDatabaseHas('reservations', ['id' => $pending->id, 'status' => 'pending']);
    $this->get(route('availability.index', $dates))->assertViewHas('unavailable', [$second->id => true]);

    $this->postJson(route('admin.reservations.status', $offline), ['status' => 'cancelled'])
        ->assertUnprocessable()->assertJsonValidationErrors('status');

    $this->actingAs($customer)->get(route('reservations.show', $offline))->assertNotFound();
    $this->postJson(route('reservations.store'), $payload)->assertUnprocessable()->assertJsonValidationErrors('unit_ids');
    $this->assertDatabaseCount('reservations', 2);

    $otherDates = ['check_in' => '2030-03-12', 'check_out' => '2030-03-14'];
    $this->post(route('reservations.store'), $otherDates + ['unit_ids' => [$second->id]])->assertSessionHasNoErrors();
    $adjacent = Reservation::query()->latest('id')->firstOrFail();
    $this->actingAs($admin)->post(route('admin.reservations.status', $adjacent), ['status' => 'confirmed'])->assertSessionHasNoErrors();
    $this->postJson(route('admin.offline-reservations.store'), $otherDates + [
        'guest_name' => 'Tamu Bentrok',
        'unit_ids' => [$second->id],
    ])->assertUnprocessable()->assertJsonValidationErrors('unit_ids');
});

test('invalid capacity and duplicate or invalid room selections cannot be submitted', function () {
    $first = VillaUnit::factory()->create(['capacity' => 2]);
    $unknown = VillaUnit::factory()->create(['capacity' => null]);
    $this->actingAs(User::factory()->create());
    $dates = ['check_in' => '2030-03-10', 'check_out' => '2030-03-12'];

    $this->postJson(route('reservations.store'), $dates + ['unit_ids' => [$first->id], 'guests' => 3])
        ->assertUnprocessable()->assertJsonValidationErrors('guests');
    $this->postJson(route('reservations.store'), $dates + ['unit_ids' => [$first->id, $unknown->id], 'guests' => 2])
        ->assertUnprocessable()->assertJsonValidationErrors('guests');
    $this->postJson(route('reservations.store'), $dates + ['unit_ids' => [$first->id, (string) $first->id]])
        ->assertUnprocessable()->assertJsonValidationErrors('unit_ids.1');
    $this->postJson(route('reservations.store'), $dates + ['unit_ids' => [$unknown->id + 1]])
        ->assertUnprocessable()->assertJsonValidationErrors('unit_ids.0');
    $this->postJson(route('reservations.store'), ['check_in' => '2030-03-04', 'check_out' => '2030-03-07', 'unit_ids' => [$first->id]])
        ->assertUnprocessable()->assertJsonValidationErrors('check_in');
    $this->assertDatabaseCount('reservations', 0);
});

test('rejection is final and administration is restricted to admins', function () {
    $room = VillaUnit::factory()->create();
    $customer = User::factory()->create();
    $owner = User::factory()->owner()->create();
    $admin = User::factory()->admin()->create();
    $dates = ['check_in' => '2030-03-10', 'check_out' => '2030-03-12'];
    $payload = $dates + ['unit_ids' => [$room->id]];

    $this->actingAs($customer)->post(route('reservations.store'), $payload)->assertSessionHasNoErrors();
    $reservation = Reservation::query()->sole();
    $this->post(route('admin.reservations.status', $reservation), ['status' => 'confirmed'])->assertForbidden();
    $this->actingAs($owner)->post(route('admin.reservations.status', $reservation), ['status' => 'confirmed'])->assertForbidden();
    $this->post(route('reservations.store'), $payload)->assertForbidden();
    $this->actingAs($admin)->post(route('reservations.store'), $payload)->assertForbidden();
    $this->get(route('reservations.index'))->assertForbidden();
    $this->post(route('admin.reservations.status', $reservation), ['status' => 'rejected'])->assertSessionHasNoErrors();
    $this->get(route('availability.index', $dates))->assertViewHas('unavailable', []);
    $this->postJson(route('admin.reservations.status', $reservation), ['status' => 'confirmed'])
        ->assertUnprocessable()->assertJsonValidationErrors('status');

    $this->actingAs($customer)->get(route('reservations.show', $reservation))->assertOk()->assertSee('Ditolak');
});

test('approval rechecks dates and capacity after an online booking is submitted', function () {
    $room = VillaUnit::factory()->create(['capacity' => 3]);
    $customer = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $dates = ['check_in' => '2030-03-10', 'check_out' => '2030-03-12'];

    $this->actingAs($customer)->post(route('reservations.store'), $dates + ['unit_ids' => [$room->id], 'guests' => 3])
        ->assertSessionHasNoErrors();
    $reservation = Reservation::query()->sole();

    $room->update(['capacity' => 2]);
    $this->actingAs($admin)->postJson(route('admin.reservations.status', $reservation), ['status' => 'confirmed'])
        ->assertUnprocessable()->assertJsonValidationErrors('guests');
    $room->update(['capacity' => 3]);
    $this->travelTo(Carbon::parse('2030-03-11 12:00', 'Asia/Makassar'));
    $this->postJson(route('admin.reservations.status', $reservation), ['status' => 'confirmed'])
        ->assertUnprocessable()->assertJsonValidationErrors('check_in');
    $this->assertDatabaseHas('reservations', ['id' => $reservation->id, 'status' => 'pending']);
});

test('a guest resumes the reservation form after login or registration', function () {
    $dateQuery = ['check_in' => '2030-03-10', 'check_out' => '2030-03-12', 'guests' => 2];
    $user = User::factory()->create();

    $this->get(route('reservations.create', $dateQuery))->assertRedirect(route('login'));
    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('reservations.create', $dateQuery));
    $this->post(route('logout'));

    $this->get(route('reservations.create', $dateQuery))->assertRedirect(route('login'));
    $this->post(route('register'), [
        'name' => 'Pengunjung Baru',
        'email' => 'pengunjung@example.test',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('reservations.create', $dateQuery));
});

test('a customer can cancel their active two room reservation until the end of H-3 in Bali', function (ReservationStatus $status) {
    $this->travelTo(Carbon::parse('2030-03-07 15:59:59', 'UTC'));
    $customer = User::factory()->create();
    $first = VillaUnit::factory()->create(['number' => 1]);
    $second = VillaUnit::factory()->create(['number' => 2]);
    $reservation = Reservation::factory()->hasAttached(collect([$first, $second]), [], 'units')->create([
        'source' => 'online',
        'created_by' => $customer->id,
        'status' => $status,
        'check_in' => '2030-03-10',
        'check_out' => '2030-03-12',
    ]);

    $this->actingAs($customer)->get(route('reservations.show', $reservation))
        ->assertOk()
        ->assertSee('07 Maret 2030')
        ->assertSee(route('reservations.cancel', $reservation));

    $this->post(route('reservations.cancel', $reservation), ['status' => 'confirmed'])
        ->assertRedirect(route('reservations.show', $reservation))
        ->assertSessionHas('status', 'Reservasi berhasil dibatalkan.');

    expect($reservation->refresh()->status)->toBe(ReservationStatus::Cancelled);
    expect($reservation->units()->count())->toBe(2);

    $this->get(route('availability.index', ['check_in' => '2030-03-10', 'check_out' => '2030-03-12']))
        ->assertOk()
        ->assertViewHas('unavailable', []);

    $this->get(route('reservations.show', $reservation))
        ->assertOk()
        ->assertSee('Dibatalkan')
        ->assertDontSee(route('reservations.cancel', $reservation));

    $this->postJson(route('reservations.cancel', $reservation))->assertUnprocessable();
})->with([ReservationStatus::Pending, ReservationStatus::Confirmed]);

test('customer cancellation is refused after the H-3 deadline even through a direct request', function (string $time, ReservationStatus $status) {
    $this->travelTo(Carbon::parse($time, 'Asia/Makassar'));
    $customer = User::factory()->create();
    $room = VillaUnit::factory()->create();
    $reservation = Reservation::factory()->hasAttached($room, [], 'units')->create([
        'source' => 'online',
        'created_by' => $customer->id,
        'status' => $status,
        'check_in' => '2030-03-10',
        'check_out' => '2030-03-12',
    ]);

    $this->actingAs($customer)->get(route('reservations.show', $reservation))
        ->assertOk()
        ->assertSee('Batas pembatalan mandiri telah lewat.')
        ->assertDontSee(route('reservations.cancel', $reservation));

    $this->from(route('reservations.show', $reservation))
        ->post(route('reservations.cancel', $reservation))
        ->assertRedirect(route('reservations.show', $reservation))
        ->assertSessionHasErrors(['status' => 'Pembatalan mandiri hanya tersedia untuk reservasi aktif paling lambat H-3 sebelum check-in (waktu Bali).']);

    expect($reservation->refresh()->status)->toBe($status);

    if ($status === ReservationStatus::Confirmed) {
        $this->get(route('availability.index', ['month' => '2030-03']))
            ->assertOk()
            ->assertSee('data-date="2030-03-11" data-status="occupied"', false);
    }
})->with([
    'H-2 at midnight' => ['2030-03-08 00:00:00', ReservationStatus::Confirmed],
    'H-1' => ['2030-03-09 12:00:00', ReservationStatus::Confirmed],
    'check-in day' => ['2030-03-10 08:00:00', ReservationStatus::Confirmed],
    'after check-in' => ['2030-03-11 10:00:00', ReservationStatus::Confirmed],
    'pending inside the deadline' => ['2030-03-08 00:00:00', ReservationStatus::Pending],
]);

test('only the customer who owns an online reservation can cancel it', function () {
    $customer = User::factory()->create();
    $other = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->owner()->create();
    $room = VillaUnit::factory()->create();
    $reservation = Reservation::factory()->hasAttached($room, [], 'units')->create([
        'source' => 'online',
        'created_by' => $customer->id,
        'status' => ReservationStatus::Confirmed,
    ]);
    $offline = Reservation::factory()->hasAttached($room, [], 'units')->create([
        'source' => 'offline',
        'created_by' => $customer->id,
    ]);

    $this->post(route('reservations.cancel', $reservation))->assertRedirect(route('login'));
    $this->actingAs($other)->post(route('reservations.cancel', $reservation))->assertNotFound();
    $this->actingAs($admin)->post(route('reservations.cancel', $reservation))->assertForbidden();
    $this->actingAs($owner)->post(route('reservations.cancel', $reservation))->assertForbidden();
    $this->actingAs($customer)->post(route('reservations.cancel', $offline))->assertNotFound();

    expect($reservation->refresh()->status)->toBe(ReservationStatus::Confirmed);
    expect($offline->refresh()->status)->toBe(ReservationStatus::Confirmed);
});

test('a customer cannot cancel a rejected reservation even before H-3', function () {
    $customer = User::factory()->create();
    $room = VillaUnit::factory()->create();
    $reservation = Reservation::factory()->hasAttached($room, [], 'units')->create([
        'source' => 'online',
        'created_by' => $customer->id,
        'status' => ReservationStatus::Rejected,
    ]);

    $this->actingAs($customer)->postJson(route('reservations.cancel', $reservation))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status');

    expect($reservation->refresh()->status)->toBe(ReservationStatus::Rejected);
});

test('admin can still handle cancellation of a confirmed reservation inside H-3', function () {
    $this->travelTo(Carbon::parse('2030-03-10 08:00:00', 'Asia/Makassar'));
    $customer = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $room = VillaUnit::factory()->create();
    $reservation = Reservation::factory()->hasAttached($room, [], 'units')->create([
        'source' => 'online',
        'created_by' => $customer->id,
        'status' => ReservationStatus::Confirmed,
        'check_in' => '2030-03-10',
        'check_out' => '2030-03-12',
    ]);

    $this->actingAs($admin)->post(route('admin.reservations.status', $reservation), ['status' => 'cancelled'])
        ->assertSessionHasNoErrors();

    expect($reservation->refresh()->status)->toBe(ReservationStatus::Cancelled);
});
