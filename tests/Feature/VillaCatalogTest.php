<?php

use App\Models\Reservation;
use App\Models\VillaUnit;
use Database\Seeders\VillaUnitSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

test('the homepage shows current unit data and links to its details', function () {
    $unit = VillaUnit::factory()->create([
        'name' => 'Unit dengan taman',
        'capacity' => 4,
        'nightly_rate' => 850000,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Unit dengan taman')
        ->assertSee('4 tamu')
        ->assertSee('Rp850.000')
        ->assertSee(route('villas.show', $unit));

    $this->get(route('villas.index'))
        ->assertOk()
        ->assertSee('id="unit-'.$unit->id.'"', false)
        ->assertSee(route('villas.show', $unit));
});

test('visitors can see both villa units and their published information', function () {
    $this->seed(VillaUnitSeeder::class);
    $photo = Storage::fake('public')->putFile('villa-units', UploadedFile::fake()->image('villa.jpg'));
    $unit = VillaUnit::query()->where('number', 1)->firstOrFail();
    $unit->update([
        'description' => 'Villa dengan halaman pribadi.',
        'facilities' => 'Kolam renang',
        'capacity' => 4,
        'nightly_rate' => 750000,
    ]);
    $unit->forceFill(['photo_path' => $photo])->save();

    $this->get(route('villas.index'))
        ->assertOk()
        ->assertSeeInOrder(['Kamar 1', 'Kamar 2'])
        ->assertSee('Villa dengan halaman pribadi.')
        ->assertSee('Kolam renang')
        ->assertSee('4 tamu')
        ->assertSee('Rp750.000')
        ->assertSee(Storage::disk('public')->url($photo))
        ->assertSee('Tarif belum tersedia');
});

test('seeding the catalog again preserves the information entered by admin', function () {
    $this->seed(VillaUnitSeeder::class);
    $unit = VillaUnit::query()->where('number', 1)->firstOrFail();
    $unit->update(['name' => 'Unit 1 dengan taman', 'nightly_rate' => 750000]);

    $this->seed(VillaUnitSeeder::class);

    $this->assertDatabaseCount('villa_units', 2);
    $this->assertDatabaseHas('villa_units', [
        'number' => 1,
        'name' => 'Unit 1 dengan taman',
        'nightly_rate' => 750000,
    ]);
});

test('visitors can view a room detail page with facilities and its availability calendar without guest names', function () {
    $this->travelTo(Carbon::parse('2030-03-05 12:00', 'Asia/Makassar'));
    $room = VillaUnit::factory()->create([
        'number' => 1,
        'name' => 'Kamar Melati',
        'description' => 'Kamar tenang menghadap taman.',
        'facilities' => "- AC\n- Wi-Fi cepat\n- Kolam renang",
        'capacity' => 4,
        'nightly_rate' => 850000,
    ]);
    $other = VillaUnit::factory()->create(['number' => 2, 'name' => 'Kamar Kenanga']);
    Reservation::factory()->hasAttached($room, [], 'units')->create([
        'guest_name' => 'Tamu Rahasia Melati',
        'check_in' => '2030-03-10',
        'check_out' => '2030-03-12',
    ]);

    $this->get(route('villas.show', $room))
        ->assertOk()
        ->assertSee('Kamar Melati')
        ->assertSee('Kamar tenang menghadap taman.')
        ->assertSee('AC')
        ->assertSee('Wi-Fi cepat')
        ->assertSee('Kolam renang')
        ->assertSee('Rp850.000')
        ->assertSee('Pesan kamar')
        ->assertSee(route('reservations.create'))
        ->assertSee('Lihat jadwal kosong')
        ->assertSee('data-date="2030-03-10" data-status="occupied"', false)
        ->assertSee('data-date="2030-03-12" data-status="available"', false)
        ->assertSee($other->name)
        ->assertDontSee('Tamu Rahasia Melati');

    $this->get(route('reservations.create'))->assertRedirect(route('login'));

    $this->get(route('villas.show', ['villaUnit' => $room, 'month' => '2030-04']))
        ->assertOk()
        ->assertSee('data-date="2030-04-01" data-status="available"', false);
});
