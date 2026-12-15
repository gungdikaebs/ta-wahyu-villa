<?php

use App\Enums\UserRole;
use App\Models\User;

test('guests are redirected to login when accessing protected routes', function (string $routeName) {
    $this->get(route($routeName))->assertRedirect(route('login'));
})->with([
    'user dashboard' => 'dashboard',
    'admin dashboard' => 'admin.dashboard',
    'owner dashboard' => 'owner.dashboard',
]);

test('standard user can access dashboard but is forbidden from admin dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee($user->name);

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('admin user can access both admin dashboard and user dashboard', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee($admin->name);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk();
});

test('owners can access their dashboard and are forbidden from the admin dashboard', function () {
    $owner = User::factory()->owner()->create();

    $this->actingAs($owner)
        ->get(route('owner.dashboard'))
        ->assertOk()
        ->assertSee('Dashboard Pemilik')
        ->assertSee($owner->name);

    $this->get(route('admin.dashboard'))->assertForbidden();
});

test('other roles are forbidden from the owner dashboard', function (UserRole $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->get(route('owner.dashboard'))
        ->assertForbidden();
})->with([
    'standard user' => UserRole::User,
    'admin' => UserRole::Admin,
]);
