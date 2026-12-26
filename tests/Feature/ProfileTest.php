<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

test('guests are redirected to login when accessing profile endpoints', function () {
    $this->get(route('profile.edit'))->assertRedirect(route('login'));
    $this->patch(route('profile.update'))->assertRedirect(route('login'));
    $this->put(route('profile.password'))->assertRedirect(route('login'));
    $this->delete(route('profile.photo.destroy'))->assertRedirect(route('login'));
});

test('authenticated users of any role can view their profile page', function (UserRole $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee($user->name)
        ->assertSee($user->email);
})->with([
    'customer' => UserRole::User,
    'admin' => UserRole::Admin,
    'owner' => UserRole::Owner,
]);

test('user can update name email and replace profile photo safely', function () {
    $disk = Storage::fake('public');
    $oldPhoto = $disk->putFile('avatars', UploadedFile::fake()->image('old.jpg'));
    $user = User::factory()->create([
        'email' => 'lama@example.test',
        'email_verified_at' => now(),
    ]);
    $user->forceFill(['photo_path' => $oldPhoto])->save();

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Nama Baru',
            'email' => 'baru@example.test',
            'photo' => UploadedFile::fake()->image('new.png'),
            'role' => UserRole::Admin->value,
            'photo_path' => 'untrusted.jpg',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->name)->toBe('Nama Baru')
        ->and($user->email)->toBe('baru@example.test')
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->role)->toBe(UserRole::User)
        ->and($user->photo_path)->not->toBe($oldPhoto)->not->toBe('untrusted.jpg');

    $disk->assertExists($user->photo_path);
    $disk->assertMissing($oldPhoto);
});

test('updating profile rejects duplicate email and invalid image files', function () {
    $disk = Storage::fake('public');
    User::factory()->create(['email' => 'dipakai@example.test']);
    $user = User::factory()->create(['email' => 'saya@example.test']);

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => 'dipakai@example.test',
            'photo' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'),
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors(['email', 'photo']);

    expect($user->refresh()->email)->toBe('saya@example.test')
        ->and($user->photo_path)->toBeNull();
    $disk->assertDirectoryEmpty('avatars');
});

test('user can delete their profile photo', function () {
    $disk = Storage::fake('public');
    $photo = $disk->putFile('avatars', UploadedFile::fake()->image('avatar.jpg'));
    $user = User::factory()->create();
    $user->forceFill(['photo_path' => $photo])->save();

    $this->actingAs($user)
        ->delete(route('profile.photo.destroy'))
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasNoErrors();

    expect($user->refresh()->photo_path)->toBeNull();
    $disk->assertMissing($photo);
});

test('user can update password only with the correct current password', function () {
    $user = User::factory()->create(['password' => 'old-password-123']);

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->put(route('profile.password'), [
            'current_password' => 'wrong-password',
            'password' => 'new-password-456',
            'password_confirmation' => 'new-password-456',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors('current_password');

    expect(Hash::check('old-password-123', $user->refresh()->password))->toBeTrue();

    $this->put(route('profile.password'), [
        'current_password' => 'old-password-123',
        'password' => 'new-password-456',
        'password_confirmation' => 'new-password-456',
    ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasNoErrors();

    expect(Hash::check('new-password-456', $user->refresh()->password))->toBeTrue();
});
