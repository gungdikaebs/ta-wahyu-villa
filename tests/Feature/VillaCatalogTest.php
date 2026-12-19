<?php

use App\Models\VillaUnit;
use Database\Seeders\VillaUnitSeeder;
use Illuminate\Http\UploadedFile;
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
        ->assertSee(route('villas.index').'#unit-'.$unit->id);

    $this->get(route('villas.index'))
        ->assertOk()
        ->assertSee('id="unit-'.$unit->id.'"', false);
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
