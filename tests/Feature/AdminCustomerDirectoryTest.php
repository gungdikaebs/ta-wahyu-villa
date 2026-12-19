<?php

use App\Models\User;

test('only administrators may open the customer directory', function () {
    $url = route('admin.customers.index');

    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    $this->actingAs(User::factory()->owner()->create())->get($url)->assertForbidden();
});

test('the admin dashboard links to a directory containing only customers', function () {
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->owner()->create();
    $customer = User::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee(route('admin.customers.index'))
        ->assertViewHas('totalCustomers', 1);

    $this->get(route('admin.customers.index'))
        ->assertOk()
        ->assertSee('1 pelanggan terdaftar')
        ->assertSee($customer->name)
        ->assertSee($customer->email)
        ->assertDontSee($owner->email)
        ->assertViewHas('customers', fn ($customers): bool => $customers->pluck('id')->all() === [$customer->id]);
});

test('customer search finds names and literal email fragments without including staff', function () {
    $admin = User::factory()->admin()->create(['email' => 'admin_utama@example.test']);
    $customer = User::factory()->create(['name' => 'Made Cendana', 'email' => 'made_utama@example.test']);
    $otherCustomer = User::factory()->create(['email' => 'putraxutama@example.test']);

    $this->actingAs($admin)
        ->get(route('admin.customers.index', ['q' => ' Cendana ']))
        ->assertOk()
        ->assertSee($customer->email)
        ->assertDontSee($otherCustomer->email);

    $this->get(route('admin.customers.index', ['q' => '_utama']))
        ->assertOk()
        ->assertSee($customer->email)
        ->assertDontSee($otherCustomer->email)
        ->assertViewHas('customers', fn ($customers): bool => $customers->pluck('id')->all() === [$customer->id]);

    $this->get(route('admin.customers.index', ['q' => 'tidak ditemukan']))
        ->assertOk()
        ->assertSee('Pelanggan tidak ditemukan.');
});

test('paging preserves the customer search term', function () {
    $admin = User::factory()->admin()->create();
    $firstCustomer = User::factory()->create(['name' => 'Tamu Melati Pertama']);
    User::factory()->count(15)->create(['name' => 'Tamu Melati']);

    $this->actingAs($admin)
        ->get(route('admin.customers.index', ['q' => 'Melati']))
        ->assertOk()
        ->assertDontSee($firstCustomer->email)
        ->assertSee('q=Melati&amp;page=2', false);

    $this->get(route('admin.customers.index', ['q' => 'Melati', 'page' => 2]))
        ->assertOk()
        ->assertSee($firstCustomer->email);
});

test('the directory opens customer details and keeps the search and page on return', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create([
        'name' => 'Pelanggan Kenanga',
        'created_at' => '2026-03-12 23:00:00',
    ]);
    User::factory()->count(15)->create(['name' => 'Pelanggan Kenanga']);
    $filters = ['q' => 'Kenanga', 'page' => 2];

    $this->actingAs($admin)
        ->get(route('admin.customers.index', $filters))
        ->assertOk()
        ->assertSee(route('admin.customers.show', ['customer' => $customer] + $filters));

    $this->get(route('admin.customers.show', ['customer' => $customer] + $filters))
        ->assertOk()
        ->assertSee($customer->name)
        ->assertSee($customer->email)
        ->assertSee('13 Maret 2026')
        ->assertSee(route('admin.customers.index', $filters));
});

test('customer details are available to administrators for customer accounts only', function () {
    $customer = User::factory()->create();
    $owner = User::factory()->owner()->create();
    $admin = User::factory()->admin()->create();
    $url = route('admin.customers.show', $customer);

    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs($customer)->get($url)->assertForbidden();
    $this->actingAs($owner)->get($url)->assertForbidden();

    $this->actingAs($admin)->get(route('admin.customers.show', $owner))->assertNotFound();
    $this->get(route('admin.customers.show', $admin))->assertNotFound();
    $this->get(route('admin.customers.show', $admin->id + 1))->assertNotFound();
});
