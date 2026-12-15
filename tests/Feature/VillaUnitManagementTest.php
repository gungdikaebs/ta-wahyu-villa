<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Models\VillaUnit;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('guests are redirected to login when accessing villa unit management', function () {
    $unit = VillaUnit::factory()->create();

    $this->get(route('admin.villa-units.index'))->assertRedirect(route('login'));
    $this->get(route('admin.villa-units.edit', $unit))->assertRedirect(route('login'));
    $this->patch(route('admin.villa-units.update', $unit))->assertRedirect(route('login'));
});

test('only admin can access villa unit management', function (UserRole $role) {
    $user = User::factory()->create(['role' => $role]);
    $unit = VillaUnit::factory()->create();

    $this->actingAs($user)->get(route('admin.villa-units.index'))->assertForbidden();
    $this->get(route('admin.villa-units.edit', $unit))->assertForbidden();
    $this->patch(route('admin.villa-units.update', $unit), ['name' => 'Perubahan tanpa izin'])
        ->assertForbidden();

    expect($unit->refresh()->name)->not->toBe('Perubahan tanpa izin');
})->with([
    'customer' => UserRole::User,
    'owner' => UserRole::Owner,
]);

test('admin can open the list and edit form for a villa unit', function () {
    $unit = VillaUnit::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.villa-units.index'))
        ->assertOk()
        ->assertSee($unit->name)
        ->assertSee(route('admin.villa-units.edit', $unit));

    $this->get(route('admin.villa-units.edit', $unit))->assertOk()->assertSee($unit->name);
});

test('admin can replace a photo and update the details of one unit', function () {
    $disk = Storage::fake('public');
    $oldPhoto = $disk->putFile('villa-units', UploadedFile::fake()->image('old.jpg'));
    $unit = VillaUnit::factory()->create(['photo_path' => $oldPhoto]);
    $otherUnit = VillaUnit::factory()->create(['name' => 'Unit lain']);

    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('admin.villa-units.update', $unit), [
            'name' => 'Villa dengan taman',
            'description' => 'Dekat dengan pantai.',
            'facilities' => "Kolam renang\nWi-Fi",
            'capacity' => 4,
            'nightly_rate' => 750000,
            'photo' => UploadedFile::fake()->image('new.jpg'),
            'number' => $otherUnit->number,
            'photo_path' => 'untrusted.jpg',
        ])
        ->assertRedirect(route('admin.villa-units.index'));

    $this->assertDatabaseHas('villa_units', [
        'id' => $unit->id,
        'number' => $unit->number,
        'name' => 'Villa dengan taman',
        'description' => 'Dekat dengan pantai.',
        'facilities' => "Kolam renang\nWi-Fi",
        'capacity' => 4,
        'nightly_rate' => 750000,
    ]);
    expect($otherUnit->refresh()->name)->toBe('Unit lain');
    $newPhoto = $unit->refresh()->photo_path;
    expect($newPhoto)->not->toBe($oldPhoto)->not->toBe('untrusted.jpg');
    $disk->assertExists($newPhoto);
    $disk->assertMissing($oldPhoto);
});

test('updating details without an upload keeps the current photo', function () {
    $unit = VillaUnit::factory()->create(['photo_path' => 'villa-units/existing.jpg']);

    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('admin.villa-units.update', $unit), ['name' => 'Nama baru'])
        ->assertRedirect(route('admin.villa-units.index'));

    expect($unit->refresh()->photo_path)->toBe('villa-units/existing.jpg');
});

test('invalid unit details and image upload are rejected before changes are saved', function () {
    $disk = Storage::fake('public');
    $unit = VillaUnit::factory()->create(['capacity' => 3, 'nightly_rate' => 500000]);

    $this->actingAs(User::factory()->admin()->create())
        ->from(route('admin.villa-units.edit', $unit))
        ->patch(route('admin.villa-units.update', $unit), [
            'name' => $unit->name,
            'capacity' => 0,
            'nightly_rate' => -1,
            'photo' => UploadedFile::fake()->create('document.pdf', 10, 'application/pdf'),
        ])
        ->assertRedirect(route('admin.villa-units.edit', $unit))
        ->assertSessionHasErrors(['capacity', 'nightly_rate', 'photo']);

    $this->assertDatabaseHas('villa_units', ['id' => $unit->id, 'capacity' => 3, 'nightly_rate' => 500000]);
    $disk->assertDirectoryEmpty('villa-units');
});
