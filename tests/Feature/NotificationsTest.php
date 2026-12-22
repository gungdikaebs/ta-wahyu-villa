<?php

use App\Actions\CreateOnlineReservation;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Models\VillaUnit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2030-03-05 12:00:00', 'Asia/Makassar'));
    config()->set('services.midtrans.server_key', 'SB-Mid-server-test-key');
    config()->set('services.midtrans.signature_secret_key', 'notification-signature-secret-for-tests');
    Http::preventStrayRequests();
});

function notificationTypes(User $user): array
{
    return $user->notifications()->pluck('type')->sort()->values()->all();
}

function notificationPayload(Payment $payment, string $signature = ''): array
{
    $amount = $payment->amount.'.00';

    return [
        'order_id' => $payment->order_id,
        'status_code' => '200',
        'gross_amount' => $amount,
        'transaction_status' => 'settlement',
        'signature_key' => $signature ?: hash('sha512', $payment->order_id.'200'.$amount.config('services.midtrans.signature_secret_key')),
    ];
}

test('online submission and approval notify the correct roles with the stored payment deadline', function () {
    $customer = User::factory()->create(['name' => 'Nama Privat Pelanggan']);
    $other = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $secondAdmin = User::factory()->admin()->create();
    $owner = User::factory()->owner()->create();
    $first = VillaUnit::factory()->create(['number' => 1, 'capacity' => 2]);
    $second = VillaUnit::factory()->create(['number' => 2, 'capacity' => 2]);

    $this->actingAs($customer)->post(route('reservations.store'), [
        'check_in' => '2030-03-10', 'check_out' => '2030-03-12', 'unit_ids' => [$first->id, $second->id], 'guests' => 4,
    ])->assertSessionHasNoErrors();
    $reservation = Reservation::query()->sole();
    expect(notificationTypes($customer))->toBe(['reservation.submitted']);
    expect(notificationTypes($admin))->toBe(['reservation.submitted']);
    expect(notificationTypes($secondAdmin))->toBe(['reservation.submitted']);
    expect(notificationTypes($owner))->toBe([]);
    expect(notificationTypes($other))->toBe([]);

    $this->actingAs($admin)->post(route('admin.reservations.status', $reservation), ['status' => 'confirmed'])->assertSessionHasNoErrors();
    $notification = $customer->notifications()->where('type', 'reservation.confirmed')->sole();
    expect($notification->data['reservation_id'])->toBe($reservation->id);
    expect(Carbon::parse($notification->data['expires_at'])->equalTo($reservation->payment->expires_at))->toBeTrue();
    expect(notificationTypes($customer))->toBe(['reservation.confirmed', 'reservation.submitted']);
    expect(notificationTypes($owner))->toBe(['reservation.confirmed']);
    expect(notificationTypes($admin))->toBe(['reservation.submitted']);
    expect($owner->notifications()->sole()->data)->not->toHaveKeys(['guest_name', 'email', 'order_id', 'snap_token']);
    expect($owner->notifications()->sole()->data['message'])->not->toContain('Silakan selesaikan pembayaran');
    $this->postJson(route('admin.reservations.status', $reservation), ['status' => 'confirmed'])->assertUnprocessable();
    $this->assertDatabaseCount('notifications', 5);
});

test('rejected and manually cancelled reservations notify only their intended recipients', function () {
    $customer = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->owner()->create();
    $room = VillaUnit::factory()->create();
    $rejected = Reservation::factory()->hasAttached($room, [], 'units')->create([
        'source' => 'online', 'created_by' => $customer->id, 'status' => ReservationStatus::Pending,
    ]);
    $cancelled = Reservation::factory()->hasAttached($room, [], 'units')->create([
        'source' => 'online', 'created_by' => $customer->id, 'status' => ReservationStatus::Pending,
    ]);

    $this->actingAs($admin)->post(route('admin.reservations.status', $rejected), ['status' => 'rejected'])->assertSessionHasNoErrors();
    expect(notificationTypes($customer))->toBe(['reservation.rejected']);
    expect(notificationTypes($admin))->toBe([]);
    expect(notificationTypes($owner))->toBe([]);

    $this->actingAs($customer)->post(route('reservations.cancel', $cancelled))->assertSessionHasNoErrors();
    expect(notificationTypes($customer))->toBe(['reservation.cancelled', 'reservation.rejected']);
    expect(notificationTypes($admin))->toBe(['reservation.cancelled']);
    expect(notificationTypes($owner))->toBe(['reservation.cancelled']);
    $this->postJson(route('reservations.cancel', $cancelled))->assertUnprocessable();
    $this->assertDatabaseCount('notifications', 4);
});

test('offline confirmation notifies the owner while a conflicting approval has no side effects', function () {
    $customer = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->owner()->create();
    $room = VillaUnit::factory()->create();
    $pending = Reservation::factory()->hasAttached($room, [], 'units')->create([
        'source' => 'online', 'created_by' => $customer->id, 'status' => ReservationStatus::Pending,
        'check_in' => '2030-03-10', 'check_out' => '2030-03-12',
    ]);

    $this->actingAs($admin)->post(route('admin.offline-reservations.store'), [
        'guest_name' => 'Identitas Offline Privat', 'unit_ids' => [$room->id], 'check_in' => '2030-03-10', 'check_out' => '2030-03-12',
    ])->assertSessionHasNoErrors();
    expect(notificationTypes($owner))->toBe(['reservation.offline_confirmed']);
    expect(notificationTypes($customer))->toBe([]);
    expect(notificationTypes($admin))->toBe([]);
    $this->postJson(route('admin.reservations.status', $pending), ['status' => 'confirmed'])->assertUnprocessable()->assertJsonValidationErrors('unit_ids');
    $this->assertDatabaseCount('notifications', 1);
    expect($pending->refresh()->status)->toBe(ReservationStatus::Pending);
});

test('business transaction rollback also rolls back database notifications', function () {
    $customer = User::factory()->create();
    User::factory()->admin()->create();
    $room = VillaUnit::factory()->create();

    expect(fn () => DB::transaction(function () use ($customer, $room) {
        app(CreateOnlineReservation::class)->handle($customer, '2030-03-10', '2030-03-12', [$room->id], null);
        throw new RuntimeException('rollback test');
    }))->toThrow(RuntimeException::class, 'rollback test');
    $this->assertDatabaseCount('reservations', 0);
    $this->assertDatabaseCount('notifications', 0);
});

test('verified payment and full manual refund notify each role once despite webhook replay', function () {
    $customer = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->owner()->create();
    $other = User::factory()->create();
    $room = VillaUnit::factory()->create();
    $reservation = Reservation::factory()->hasAttached($room, [], 'units')->create([
        'source' => 'online', 'created_by' => $customer->id, 'status' => ReservationStatus::Confirmed,
        'check_in' => '2030-03-10', 'check_out' => '2030-03-12',
    ]);
    $payment = Payment::factory()->for($reservation)->create(['order_id' => 'ORDER-NOTICE-1']);
    $remote = [
        'status_code' => '200', 'order_id' => $payment->order_id, 'transaction_id' => 'tx-notice-1',
        'transaction_status' => 'settlement', 'fraud_status' => 'accept', 'payment_type' => 'bank_transfer',
        'gross_amount' => $payment->amount.'.00',
    ];
    Http::fake([
        'https://api.sandbox.midtrans.com/v2/ORDER-NOTICE-1/status' => Http::response($remote),
        'https://api.sandbox.midtrans.com/v2/tx-notice-1/status' => Http::response($remote),
    ]);

    $this->postJson(route('midtrans.notifications'), notificationPayload($payment, 'forged'))->assertForbidden();
    $this->assertDatabaseCount('notifications', 0);
    $this->postJson(route('midtrans.notifications'), notificationPayload($payment))->assertOk();
    foreach ([$customer, $admin, $owner] as $recipient) {
        expect(notificationTypes($recipient))->toBe(['payment.paid']);
    }
    $paidNotice = $customer->notifications()->sole();
    $this->actingAs($customer)->post(route('notifications.read', $paidNotice->id))->assertRedirect();
    $this->postJson(route('midtrans.notifications'), notificationPayload($payment))->assertOk();
    $this->assertDatabaseCount('notifications', 3);
    expect($paidNotice->refresh()->read_at)->not->toBeNull();
    expect($payment->refresh()->status)->toBe(PaymentStatus::Paid);

    $this->post(route('reservations.cancel', $reservation))->assertSessionHasNoErrors();
    expect($payment->refresh()->status)->toBe(PaymentStatus::RefundPending);
    foreach ([$customer, $admin, $owner] as $recipient) {
        expect(notificationTypes($recipient))->toBe(['payment.paid', 'payment.refund_pending', 'reservation.cancelled']);
    }
    $this->actingAs($admin)->post(route('admin.payments.refund.manual', $payment), ['refund_reference' => 'PRIVATE-REFUND-REFERENCE'])->assertSessionHasNoErrors();
    expect($payment->refresh()->status)->toBe(PaymentStatus::Refunded);
    foreach ([$customer, $admin, $owner] as $recipient) {
        expect(notificationTypes($recipient))->toBe(['payment.paid', 'payment.refund_pending', 'payment.refunded', 'reservation.cancelled']);
        expect(json_encode($recipient->notifications()->get()->pluck('data')))->not->toContain('PRIVATE-REFUND-REFERENCE', 'ORDER-NOTICE-1', 'tx-notice-1');
    }
    expect(notificationTypes($other))->toBe([]);
    $this->postJson(route('midtrans.notifications'), notificationPayload($payment))->assertOk();
    $this->assertDatabaseCount('notifications', 12);
});

test('expiry releases the reservation and late settlement raises new refund notices without repeating expiry', function () {
    $customer = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->owner()->create();
    $room = VillaUnit::factory()->create();
    $reservation = Reservation::factory()->hasAttached($room, [], 'units')->create([
        'source' => 'online', 'created_by' => $customer->id, 'status' => ReservationStatus::Confirmed,
    ]);
    $payment = Payment::factory()->for($reservation)->create(['order_id' => 'ORDER-NOTICE-LATE', 'expires_at' => now()->subMinute()]);

    $this->artisan('app:reconcile-payments')->assertSuccessful();
    expect($reservation->refresh()->status)->toBe(ReservationStatus::Cancelled);
    expect(notificationTypes($customer))->toBe(['payment.expired']);
    expect(notificationTypes($admin))->toBe(['payment.expired']);
    expect(notificationTypes($owner))->toBe(['reservation.cancelled']);
    $this->artisan('app:reconcile-payments')->assertSuccessful();
    $this->assertDatabaseCount('notifications', 3);

    Http::fake([
        'https://api.sandbox.midtrans.com/v2/ORDER-NOTICE-LATE/status' => Http::response([
            'status_code' => '200', 'order_id' => $payment->order_id, 'transaction_id' => 'tx-notice-late',
            'transaction_status' => 'settlement', 'fraud_status' => 'accept', 'payment_type' => 'qris',
            'gross_amount' => $payment->amount.'.00',
        ]),
        'https://api.sandbox.midtrans.com/v2/tx-notice-late/status' => Http::response([
            'status_code' => '200', 'order_id' => $payment->order_id, 'transaction_id' => 'tx-notice-late',
            'transaction_status' => 'settlement', 'fraud_status' => 'accept', 'payment_type' => 'qris',
            'gross_amount' => $payment->amount.'.00',
        ]),
    ]);
    $this->postJson(route('midtrans.notifications'), notificationPayload($payment))->assertOk();
    $this->postJson(route('midtrans.notifications'), notificationPayload($payment))->assertOk();
    expect($payment->refresh()->status)->toBe(PaymentStatus::RefundPending);
    expect($reservation->refresh()->status)->toBe(ReservationStatus::Cancelled);
    expect(notificationTypes($customer))->toBe(['payment.expired', 'payment.paid', 'payment.refund_pending']);
    expect(notificationTypes($admin))->toBe(['payment.expired', 'payment.paid', 'payment.refund_pending']);
    expect(notificationTypes($owner))->toBe(['payment.paid', 'payment.refund_pending', 'reservation.cancelled']);
    $this->assertDatabaseCount('notifications', 9);
});

test('notification pages are private and read actions update only the authenticated user', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $firstReservation = Reservation::factory()->create(['source' => 'online', 'created_by' => $first->id]);
    $secondReservation = Reservation::factory()->create(['source' => 'online', 'created_by' => $second->id]);
    $firstNotice = $first->notifications()->create([
        'id' => (string) Str::uuid(), 'type' => 'reservation.submitted',
        'data' => ['title' => 'Notifikasi Pertama', 'message' => 'Pengajuan diterima.', 'reservation_id' => $firstReservation->id, 'category' => 'reservation', 'check_in' => '2030-03-10'],
    ]);
    $secondNotice = $second->notifications()->create([
        'id' => (string) Str::uuid(), 'type' => 'reservation.submitted',
        'data' => ['title' => 'Notifikasi Pengguna Lain', 'message' => 'Pengajuan lain.', 'reservation_id' => $secondReservation->id, 'category' => 'reservation', 'check_in' => '2030-03-10'],
    ]);
    $first->notifications()->create([
        'id' => (string) Str::uuid(), 'type' => 'reservation.confirmed',
        'data' => ['title' => 'Notifikasi Kedua', 'message' => 'Pengajuan dikonfirmasi.', 'reservation_id' => $firstReservation->id, 'category' => 'reservation', 'check_in' => '2030-03-10'],
    ]);

    $this->get(route('notifications.index'))->assertRedirect(route('login'));
    $this->post(route('notifications.readAll'))->assertRedirect(route('login'));
    $this->actingAs($first)->get(route('notifications.index'))
        ->assertOk()->assertSee('Notifikasi Pertama')->assertSee('Notifikasi Kedua')->assertDontSee('Notifikasi Pengguna Lain')
        ->assertSee('data-unread-count="2"', false);
    $this->post(route('notifications.read', $secondNotice->id))->assertNotFound();
    $this->post(route('notifications.open', $secondNotice->id))->assertNotFound();
    $this->actingAs($admin)->post(route('notifications.read', $firstNotice->id))->assertNotFound();
    $this->actingAs($first)->post(route('notifications.read', $firstNotice->id))->assertRedirect();
    $readAt = $firstNotice->refresh()->read_at;
    expect($readAt)->not->toBeNull();
    $this->travel(1)->minutes();
    $this->post(route('notifications.read', $firstNotice->id))->assertRedirect();
    expect($firstNotice->refresh()->read_at->equalTo($readAt))->toBeTrue();
    $this->get(route('notifications.index', ['status' => 'unread']))
        ->assertOk()->assertDontSee('Notifikasi Pertama')->assertSee('Notifikasi Kedua')->assertSee('data-unread-count="1"', false);
    $this->post(route('notifications.readAll'))->assertRedirect();
    $this->get(route('notifications.index', ['status' => 'unread']))->assertOk()->assertSee('data-unread-count="0"', false);
    expect($first->unreadNotifications()->count())->toBe(0);
    expect($secondNotice->refresh()->read_at)->toBeNull();
    $this->post(route('notifications.open', $firstNotice->id))->assertRedirect(route('reservations.show', $firstReservation));
});

test('owner opens an operational notification without access to the admin or guest detail', function () {
    $owner = User::factory()->owner()->create();
    $admin = User::factory()->admin()->create();
    $room = VillaUnit::factory()->create();
    $this->actingAs($admin)->post(route('admin.offline-reservations.store'), [
        'guest_name' => 'Nama Offline Rahasia', 'unit_ids' => [$room->id], 'check_in' => '2030-03-10', 'check_out' => '2030-03-12',
    ])->assertSessionHasNoErrors();
    $notification = $owner->notifications()->sole();

    $this->actingAs($owner)->get(route('notifications.index'))->assertOk()->assertDontSee('Nama Offline Rahasia');
    $this->post(route('notifications.open', $notification->id))->assertRedirect(route('owner.schedule', ['month' => '2030-03']));
    expect($notification->refresh()->read_at)->not->toBeNull();
});

test('notification pagination retains the unread filter and dashboard badge reflects all unread rows', function () {
    $user = User::factory()->create();
    for ($i = 0; $i < 16; $i++) {
        $user->notifications()->create([
            'id' => (string) Str::uuid(), 'type' => 'reservation.submitted',
            'data' => ['title' => 'Notifikasi '.$i, 'message' => 'Pengajuan.', 'reservation_id' => 1, 'category' => 'reservation', 'check_in' => '2030-03-10'],
        ]);
    }
    $response = $this->actingAs($user)->get(route('notifications.index', ['status' => 'unread']))
        ->assertOk()->assertViewHas('unreadCount', 16)->assertSee('data-unread-count="16"', false)
        ->assertViewHas('notifications', fn ($rows) => $rows->count() === 15 && $rows->total() === 16);
    $next = $response->viewData('notifications')->nextPageUrl();
    $this->get($next)->assertOk()->assertViewHas('notifications', fn ($rows) => $rows->count() === 1);
    $this->get(route('dashboard'))->assertOk()->assertSee('data-unread-count="16"', false);
});

test('a first verified full refund reports both receipt and refund without duplication', function () {
    $customer = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->owner()->create();
    $reservation = Reservation::factory()->create([
        'source' => 'online', 'created_by' => $customer->id, 'status' => ReservationStatus::Cancelled,
    ]);
    $payment = Payment::factory()->for($reservation)->create([
        'order_id' => 'ORDER-NOTICE-REFUNDED', 'status' => PaymentStatus::Expired,
    ]);
    $remote = [
        'status_code' => '200', 'order_id' => $payment->order_id, 'transaction_id' => 'tx-notice-refunded',
        'transaction_status' => 'refund', 'payment_type' => 'gopay', 'gross_amount' => $payment->amount.'.00',
        'refund_amount' => $payment->amount.'.00',
        'refunds' => [['refund_amount' => $payment->amount.'.00', 'refund_key' => 'REF-KEY', 'bank_confirmed_at' => '2030-03-05 12:00:00']],
    ];
    Http::fake([
        'https://api.sandbox.midtrans.com/v2/ORDER-NOTICE-REFUNDED/status' => Http::response($remote),
        'https://api.sandbox.midtrans.com/v2/tx-notice-refunded/status' => Http::response($remote),
    ]);

    $this->postJson(route('midtrans.notifications'), notificationPayload($payment))->assertOk();
    $this->postJson(route('midtrans.notifications'), notificationPayload($payment))->assertOk();
    expect($payment->refresh()->status)->toBe(PaymentStatus::Refunded);
    foreach ([$customer, $admin, $owner] as $recipient) {
        expect(notificationTypes($recipient))->toBe(['payment.paid', 'payment.refunded']);
    }
    $this->assertDatabaseCount('notifications', 6);
});
