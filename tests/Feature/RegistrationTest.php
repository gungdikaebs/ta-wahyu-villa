<?php

use App\Enums\UserRole;
use App\Models\User;

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register with the default user role', function (UserRole $requestedRole) {
    $response = $this->post(route('register'), [
        'name' => 'Budi Santoso',
        'email' => 'budi@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => $requestedRole->value,
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticated();

    $user = User::query()->where('email', 'budi@example.com')->firstOrFail();
    expect($user->role)->toBe(UserRole::User);
})->with([
    'requested admin role' => UserRole::Admin,
    'requested owner role' => UserRole::Owner,
]);

test('registration validates required fields', function () {
    $response = $this->from(route('register'))->post(route('register'), []);

    $response->assertRedirect(route('register'));
    $response->assertSessionHasErrors(['name', 'email', 'password']);
    $this->assertGuest();
});

test('registration rejects duplicate email and mismatched password confirmation', function () {
    User::factory()->create(['email' => 'existing@example.com']);

    $response = $this->from(route('register'))->post(route('register'), [
        'name' => 'Test User',
        'email' => 'existing@example.com',
        'password' => 'password123',
        'password_confirmation' => 'different-password',
    ]);

    $response->assertRedirect(route('register'));
    $response->assertSessionHasErrors(['email', 'password']);
    $this->assertGuest();
});
