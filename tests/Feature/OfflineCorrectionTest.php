<?php

use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Models\VillaUnit;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2030-03-10 00:15', 'Asia/Makassar'));
});

function offlineCorrectionPayload(array $rooms): array
{
    return [
        'guest_name' => 'Nama Koreksi',
        'check_in' => '2030-03-15',
        'check_out' => '2030-03-18',
        'unit_ids' => $rooms,
        'version' => 1,
    ];
}

test('admin changes an offline stay on its check-in day and the owner receives one private-safe notification', function () {
    [$first, $second, $third] = VillaUnit::factory()->count(3)->create();
    $owner = User::factory()->owner()->create();
    $admin = User::factory()->admin()->create();
    $stay = Reservation::factory()->hasAttached([$first, $second], [], 'units')->create([
        'check_in' => '2030-03-10', 'check_out' => '2030-03-16',
    ]);

    $this->actingAs($admin)->get(route('admin.reservations.show', $stay))->assertOk()->assertSee('Koreksi reservasi offline');
    $this->patch(route('admin.offline-reservations.update', $stay), offlineCorrectionPayload([$third->id, $second->id]))
        ->assertSessionHasNoErrors()->assertRedirect(route('admin.reservations.show', $stay));

    expect($stay->refresh()->guest_name)->toBe('Nama Koreksi')
        ->and($stay->check_in->toDateString())->toBe('2030-03-15')
        ->and($stay->check_out->toDateString())->toBe('2030-03-18')
        ->and($stay->units->modelKeys())->toEqualCanonicalizing([$third->id, $second->id])
        ->and($stay->schedule_version)->toBe(2)
        ->and($stay->schedule_changed_by)->toBe($admin->id);
    $notice = $owner->notifications()->sole();
    expect($notice->type)->toBe('reservation.offline_updated')
        ->and($notice->data['check_in'])->toBe('2030-03-15')
        ->and($notice->data)->not->toHaveKey('guest_name');
    $this->get(route('availability.index', ['check_in' => '2030-03-15', 'check_out' => '2030-03-16']))
        ->assertOk()->assertViewHas('unavailable', fn ($ids) => isset($ids[$third->id], $ids[$second->id]) && ! isset($ids[$first->id]));
});

test('conflict on one new room preserves the entire original offline stay', function () {
    [$original, $free, $taken] = VillaUnit::factory()->count(3)->create();
    $owner = User::factory()->owner()->create();
    $stay = Reservation::factory()->hasAttached($original, [], 'units')->create(['guest_name' => 'Awal', 'check_in' => '2030-03-13', 'check_out' => '2030-03-15']);
    Reservation::factory()->hasAttached($taken, [], 'units')->create(['check_in' => '2030-03-17', 'check_out' => '2030-03-19']);

    $this->actingAs(User::factory()->admin()->create())->patch(route('admin.offline-reservations.update', $stay), offlineCorrectionPayload([$free->id, $taken->id]))->assertSessionHasErrors('unit_ids');

    expect($stay->refresh()->units->modelKeys())->toBe([$original->id])
        ->and($stay->guest_name)->toBe('Awal')
        ->and($stay->check_in->toDateString())->toBe('2030-03-13')
        ->and($stay->check_out->toDateString())->toBe('2030-03-15')
        ->and($stay->schedule_version)->toBe(1)
        ->and($owner->notifications()->count())->toBe(0);
});

test('a stale admin cannot overwrite or cancel a newer correction', function () {
    $unit = VillaUnit::factory()->create();
    $stay = Reservation::factory()->hasAttached($unit, [], 'units')->create();
    $owner = User::factory()->owner()->create();
    $payload = offlineCorrectionPayload([$unit->id]);
    $url = route('admin.offline-reservations.update', $stay);

    $this->actingAs(User::factory()->admin()->create())->patch($url, $payload)->assertSessionHasNoErrors();
    $this->actingAs(User::factory()->admin()->create())->patch($url, ['guest_name' => 'Data lama'] + $payload)->assertSessionHasErrors('version');
    $this->post(route('admin.offline-reservations.cancel', $stay), ['version' => 1, 'confirm' => 1])->assertSessionHasErrors('version');

    expect($stay->refresh()->guest_name)->toBe('Nama Koreksi')
        ->and($stay->status)->toBe(ReservationStatus::Confirmed)
        ->and($stay->schedule_version)->toBe(2)
        ->and($owner->notifications()->count())->toBe(1);
});

test('confirmed cancellation releases the rooms once while preserving booking history', function () {
    $unit = VillaUnit::factory()->create();
    $stay = Reservation::factory()->hasAttached($unit, [], 'units')->create(['check_in' => '2030-03-10', 'check_out' => '2030-03-12']);
    $owner = User::factory()->owner()->create();
    $url = route('admin.offline-reservations.cancel', $stay);
    $this->actingAs(User::factory()->admin()->create())->post($url, ['version' => 1])->assertSessionHasErrors('confirm');
    expect($stay->refresh()->status)->toBe(ReservationStatus::Confirmed);

    $this->post($url, ['version' => 1, 'confirm' => 1])->assertSessionHasNoErrors()->assertRedirect(route('admin.reservations.show', $stay));
    $this->post($url, ['version' => 2, 'confirm' => 1])->assertSessionHasErrors('version');

    expect($stay->refresh()->status)->toBe(ReservationStatus::Cancelled)
        ->and($stay->units->modelKeys())->toBe([$unit->id])
        ->and($owner->notifications()->sole()->type)->toBe('reservation.offline_cancelled');
    $this->get(route('availability.index', ['check_in' => '2030-03-10', 'check_out' => '2030-03-12']))->assertOk()->assertViewHas('unavailable', []);
});

test('owner and customer cannot correct or cancel an offline stay', function (UserRole $role) {
    $unit = VillaUnit::factory()->create();
    $stay = Reservation::factory()->hasAttached($unit, [], 'units')->create();

    $this->actingAs(User::factory()->create(['role' => $role]))->patch(route('admin.offline-reservations.update', $stay), offlineCorrectionPayload([$unit->id]))->assertForbidden();
    $this->post(route('admin.offline-reservations.cancel', $stay), ['version' => 1, 'confirm' => 1])->assertForbidden();

    expect($stay->refresh()->schedule_version)->toBe(1);
})->with([UserRole::Owner, UserRole::User]);

test('online or payment-linked reservations cannot be changed via offline operations', function (string $source) {
    $unit = VillaUnit::factory()->create();
    $stay = Reservation::factory()->hasAttached($unit, [], 'units')->create(['source' => $source]);
    if ($source === 'offline') {
        Payment::factory()->create(['reservation_id' => $stay->id]);
    }

    $this->actingAs(User::factory()->admin()->create())->patch(route('admin.offline-reservations.update', $stay), offlineCorrectionPayload([$unit->id]))->assertForbidden();
    $this->post(route('admin.offline-reservations.cancel', $stay), ['version' => 1, 'confirm' => 1])->assertForbidden();

    expect($stay->refresh()->schedule_version)->toBe(1);
})->with(['online', 'offline']);

test('the WITA day after arrival closes both offline actions even when UTC is still the day of arrival', function () {
    $unit = VillaUnit::factory()->create();
    $stay = Reservation::factory()->hasAttached($unit, [], 'units')->create(['check_in' => '2030-03-09', 'check_out' => '2030-03-12']);

    $this->actingAs(User::factory()->admin()->create())->patch(route('admin.offline-reservations.update', $stay), offlineCorrectionPayload([$unit->id]))->assertSessionHasErrors('check_in');
    $this->post(route('admin.offline-reservations.cancel', $stay), ['version' => 1, 'confirm' => 1])->assertSessionHasErrors('check_in');

    expect($stay->refresh()->status)->toBe(ReservationStatus::Confirmed)
        ->and($stay->schedule_version)->toBe(1);
});
