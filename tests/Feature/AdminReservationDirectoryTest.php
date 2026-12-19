<?php

use App\Models\Reservation;
use App\Models\User;
use App\Models\VillaUnit;
use Illuminate\Support\Carbon;

test('only administrators may read reservations in the admin panel', function () {
    $reservation = Reservation::factory()->create();
    $urls = [route('admin.reservations.index'), route('admin.reservations.show', $reservation)];

    foreach ($urls as $url) {
        $this->get($url)->assertRedirect(route('login'));
    }

    foreach ([User::factory()->create(), User::factory()->owner()->create()] as $account) {
        $this->actingAs($account);
        foreach ($urls as $url) {
            $this->get($url)->assertForbidden();
        }
    }
});

test('admin reservation filters combine guest source and checkout period', function () {
    $this->travelTo(Carbon::parse('2030-03-05 12:00', 'Asia/Makassar'));
    $admin = User::factory()->admin()->create();
    $reservation = Reservation::factory()->create([
        'guest_name' => 'Tamu Kenanga',
        'check_in' => '2030-03-06',
        'check_out' => '2030-03-08',
    ]);
    Reservation::factory()->create([
        'guest_name' => 'Tamu Kenanga Lama',
        'check_in' => '2030-03-03',
        'check_out' => '2030-03-05',
    ]);
    Reservation::factory()->create(['guest_name' => 'Tamu Melati']);
    Reservation::factory()->create(['guest_name' => 'Tamu Kenanga Online', 'source' => 'online']);

    $filters = ['q' => 'Kenanga', 'source' => 'offline', 'period' => 'upcoming'];

    $this->actingAs($admin)
        ->get(route('admin.reservations.index', $filters))
        ->assertOk()
        ->assertSee($reservation->guest_name)
        ->assertSee(route('admin.reservations.show', ['reservation' => $reservation] + $filters))
        ->assertViewHas('reservations', fn ($reservations): bool => $reservations->pluck('id')->all() === [$reservation->id]);

    $this->get(route('admin.reservations.index', ['period' => 'past']))
        ->assertOk()
        ->assertSee('Tamu Kenanga Lama')
        ->assertViewHas('reservations', fn ($reservations): bool => $reservations->total() === 1);
});

test('admin can open a two room reservation and return to the filtered listing', function () {
    $admin = User::factory()->admin()->create();
    $first = VillaUnit::factory()->create(['number' => 1, 'name' => 'Kamar Melati']);
    $second = VillaUnit::factory()->create(['number' => 2, 'name' => 'Kamar Kenanga']);
    $reservation = Reservation::factory()->hasAttached([$first, $second], [], 'units')->create([
        'guest_name' => 'Tamu Reservasi',
        'check_in' => '2030-03-10',
        'check_out' => '2030-03-13',
    ]);

    $filters = ['q' => 'Tamu', 'source' => 'offline', 'page' => 2];

    $this->actingAs($admin)
        ->get(route('admin.reservations.show', ['reservation' => $reservation] + $filters))
        ->assertOk()
        ->assertSee('Tamu Reservasi')
        ->assertSee('Kamar Melati')
        ->assertSee('Kamar Kenanga')
        ->assertSee('3 malam')
        ->assertSee('10 Maret 2030')
        ->assertSee('13 Maret 2030')
        ->assertSee(route('admin.reservations.index', $filters))
        ->assertSee(route('admin.schedule', ['month' => '2030-03']));

    $this->get(route('admin.reservations.show', $reservation->id + 1))->assertNotFound();
});
