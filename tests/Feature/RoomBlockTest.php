<?php

use App\Models\Reservation;
use App\Models\RoomBlock;
use App\Models\User;
use App\Models\VillaUnit;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2030-01-28 12:00', config('app.villa_timezone')));
    $this->admin = User::factory()->admin()->create();
    $this->room = VillaUnit::factory()->create(['capacity' => 3]);
    $this->block = [
        'room_id' => $this->room->id,
        'starts_on' => '2030-01-31',
        'ends_on' => '2030-02-02',
        'reason' => 'Perbaikan AC internal',
    ];
    $this->storeBlock = route('admin.room-blocks.store');
    $this->actingAs($this->admin);
});

test('repair spans two months and the reason stays visible only to admin', function () {
    $other = VillaUnit::factory()->create();
    $this->post($this->storeBlock, $this->block)->assertSessionHasNoErrors()->assertSessionHas('maintenance_status');
    $this->get(route('admin.schedule', ['month' => '2030-01']))->assertOk()->assertSee($this->block['reason'])
        ->assertSee('data-date="2030-01-31" data-status="maintenance"', false);
    $this->actingAs(User::factory()->owner()->create())->get(route('owner.schedule', ['month' => '2030-02']))
        ->assertOk()->assertSee('data-date="2030-02-01" data-status="maintenance"', false)
        ->assertDontSee($this->block['reason'])->assertDontSee($this->storeBlock);
    $this->get(route('availability.index', ['check_in' => '2030-02-01', 'check_out' => '2030-02-02']))
        ->assertOk()->assertViewHas('unavailable', [$this->room->id => true])->assertDontSee($this->block['reason'])
        ->assertSee('data-date="2030-02-01" data-status="occupied"', false)->assertDontSee('data-status="maintenance"', false);
    foreach ([['2030-01-29', '2030-01-31'], ['2030-02-02', '2030-02-04']] as [$start,$end]) {
        $this->get(route('availability.index', ['check_in' => $start, 'check_out' => $end]))->assertViewHas('unavailable', []);
    }
    $this->assertDatabaseCount('reservations', 0);
});

test('a block rejects offline stays and new online requests and prevents approval of earlier requests', function () {
    $customer = User::factory()->create();
    $dates = ['check_in' => '2030-01-31', 'check_out' => '2030-02-01', 'unit_ids' => [$this->room->id]];
    $this->actingAs($customer)->post(route('reservations.store'), $dates)->assertSessionHasNoErrors();
    $stay = Reservation::sole();
    $this->actingAs($this->admin)->post($this->storeBlock, $this->block)->assertSessionHasNoErrors();
    $this->post(route('admin.reservations.status', $stay), ['status' => 'confirmed'])->assertSessionHasErrors('unit_ids');
    $this->post(route('admin.offline-reservations.store'), $dates + ['guest_name' => 'Tamu'])->assertSessionHasErrors('unit_ids');
    $this->actingAs($customer)->post(route('reservations.store'), $dates)->assertSessionHasErrors('unit_ids');
    $this->assertDatabaseCount('reservations', 1);
    $this->assertDatabaseCount('payments', 0);
    expect($stay->refresh()->status->value)->toBe('pending');
});

test('confirmed bookings and overlapping repairs prevent blocks but adjacent dates work', function () {
    Reservation::factory()->hasAttached($this->room, [], 'units')->create(['check_in' => '2030-01-29', 'check_out' => '2030-01-31']);
    $this->post($this->storeBlock, array_replace($this->block, ['starts_on' => '2030-01-30']))->assertSessionHasErrorsIn('maintenance', 'room_id');
    $this->post($this->storeBlock, $this->block)->assertSessionHas('maintenance_status');
    $this->post($this->storeBlock, $this->block)->assertSessionHasErrorsIn('maintenance', 'room_id');
    $this->post($this->storeBlock, array_replace($this->block, ['starts_on' => '2030-02-02', 'ends_on' => '2030-02-03']))->assertSessionHas('maintenance_status');
    $this->assertDatabaseCount('room_blocks', 2);
});

test('releasing an active block preserves previous nights and reopens today only once', function () {
    $this->post($this->storeBlock, $this->block)->assertSessionHasNoErrors();
    $block = RoomBlock::sole();
    $url = route('admin.room-blocks.destroy', $block);
    $this->travelTo(Carbon::parse('2030-02-01 00:01', config('app.villa_timezone')));
    $this->delete($url)->assertSessionHasErrorsIn('maintenance', 'confirm');
    $this->delete($url, ['confirm' => 1])->assertSessionHas('maintenance_status');
    $this->get(route('admin.schedule', ['month' => '2030-01']))->assertOk()->assertSee('data-date="2030-01-31" data-status="maintenance"', false);
    $this->get(route('availability.index', ['check_in' => '2030-02-01', 'check_out' => '2030-02-02']))->assertViewHas('unavailable', []);
    expect($block->refresh()->released_by)->toEqual($this->admin->id);
    $this->delete($url, ['confirm' => 1])->assertSessionHasErrorsIn('maintenance', 'confirm');
});

test('releasing a future block allows rebooking every night of its original range', function () {
    $this->post($this->storeBlock, $this->block)->assertSessionHasNoErrors();
    $this->delete(route('admin.room-blocks.destroy', RoomBlock::sole()), ['confirm' => 1])->assertSessionHas('maintenance_status');
    $this->post(route('admin.offline-reservations.store'), ['guest_name' => 'Tamu Baru', 'unit_ids' => [$this->room->id], 'check_in' => '2030-01-31', 'check_out' => '2030-02-02'])->assertSessionHas('status');
    $this->assertDatabaseCount('reservations', 1);
});

test('owner and customer cannot block or release rooms', function (string $role) {
    $this->post($this->storeBlock, $this->block)->assertSessionHasNoErrors();
    $block = RoomBlock::sole();
    $this->actingAs(User::factory()->create(['role' => $role]))->post($this->storeBlock, $this->block)->assertForbidden();
    $this->delete(route('admin.room-blocks.destroy', $block), ['confirm' => 1])->assertForbidden();
    expect($block->refresh()->released_at)->toBeNull();
})->with(['owner', 'user']);

test('invalid repair input cannot change the room calendar', function (string $key, mixed $value) {
    $this->post($this->storeBlock, array_replace($this->block, [$key => $value]))->assertSessionHasErrorsIn('maintenance', $key);
    $this->assertDatabaseCount('room_blocks', 0);
})->with([['room_id', 999999], ['starts_on', '2030-01-27'], ['ends_on', '2030-01-31'], ['ends_on', '2030-01-30'], ['reason', ' '], ['reason', str_repeat('a', 256)]]);
