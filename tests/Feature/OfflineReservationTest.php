<?php

use App\Models\Reservation;
use App\Models\User;
use App\Models\VillaUnit;
use Illuminate\Support\Carbon;

test('admin can save an offline reservation for both units and the public calendar updates', function () {
    $this->travelTo(Carbon::parse('2030-03-05 12:00', 'Asia/Makassar'));
    $first = VillaUnit::factory()->create(['number' => 1]);
    $second = VillaUnit::factory()->create(['number' => 2]);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.offline-reservations.store'), [
            'guest_name' => 'Tamu Offline',
            'unit_ids' => [$second->id, $first->id],
            'check_in' => '2030-03-10',
            'check_out' => '2030-03-12',
            'source' => 'online',
            'created_by' => 9999,
        ])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'Reservasi offline berhasil disimpan.')
        ->assertRedirect(route('admin.schedule', ['month' => '2030-03']));

    $reservation = Reservation::query()->sole();

    $this->assertDatabaseHas('reservations', ['id' => $reservation->id, 'created_by' => $admin->id, 'source' => 'offline']);
    $this->assertDatabaseCount('reservation_villa_unit', 2);
    $this->get(route('availability.index', ['check_in' => '2030-03-10', 'check_out' => '2030-03-11']))
        ->assertOk()
        ->assertViewHas('unavailable', [$first->id => true, $second->id => true])
        ->assertDontSee('Tamu Offline');
});

test('a collision on one unit rejects the whole submission while adjacent stays are allowed', function () {
    $this->travelTo(Carbon::parse('2030-03-05 12:00', 'Asia/Makassar'));
    $first = VillaUnit::factory()->create();
    $second = VillaUnit::factory()->create();
    Reservation::factory()->hasAttached($first, [], 'units')->create([
        'check_in' => '2030-03-10',
        'check_out' => '2030-03-12',
    ]);
    $url = route('admin.offline-reservations.store');
    $payload = ['guest_name' => 'Tamu Berikutnya', 'unit_ids' => [$first->id, $second->id]];

    $this->actingAs(User::factory()->admin()->create())
        ->from(route('admin.schedule'))
        ->post($url, $payload + ['check_in' => '2030-03-11', 'check_out' => '2030-03-13'])
        ->assertRedirect(route('admin.schedule'))
        ->assertSessionHasErrors(['unit_ids' => 'Setidaknya satu kamar yang dipilih sudah terisi pada tanggal tersebut.']);
    $this->assertDatabaseCount('reservations', 1);
    $this->assertDatabaseCount('reservation_villa_unit', 1);

    $this->post($url, $payload + ['check_in' => '2030-03-12', 'check_out' => '2030-03-14'])
        ->assertSessionHasNoErrors();
    $this->post($url, $payload + ['check_in' => '2030-03-08', 'check_out' => '2030-03-10'])
        ->assertSessionHasNoErrors();
    $this->assertDatabaseCount('reservations', 3);
    $this->assertDatabaseCount('reservation_villa_unit', 5);
});

test('unauthorized roles cannot create offline reservations', function () {
    $url = route('admin.offline-reservations.store');

    $this->post($url)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->post($url)->assertForbidden();
    $this->actingAs(User::factory()->owner()->create())->post($url)->assertForbidden();
    $this->assertDatabaseCount('reservations', 0);
});

test('the offline form requires a guest name dates and selected units', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->postJson(route('admin.offline-reservations.store'))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['guest_name', 'check_in', 'check_out', 'unit_ids']);
    $this->assertDatabaseCount('reservations', 0);
});

test('invalid or repeated units are rejected in the offline form', function () {
    $this->travelTo(Carbon::parse('2030-03-05 12:00', 'Asia/Makassar'));
    $unit = VillaUnit::factory()->create();
    $payload = ['guest_name' => 'Tamu Offline', 'check_in' => '2030-03-10', 'check_out' => '2030-03-12'];
    $this->actingAs(User::factory()->admin()->create());

    $this->postJson(route('admin.offline-reservations.store'), $payload + ['unit_ids' => [$unit->id, (string) $unit->id]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['unit_ids.1' => 'Setiap kamar hanya boleh dipilih sekali.']);
    $this->postJson(route('admin.offline-reservations.store'), $payload + ['unit_ids' => [$unit->id + 1]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['unit_ids.0' => 'Kamar yang dipilih tidak ditemukan.']);
    $this->assertDatabaseCount('reservations', 0);
});
