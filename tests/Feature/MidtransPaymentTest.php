<?php

use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Models\VillaUnit;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2030-03-05 12:00:00', 'Asia/Makassar'));
    config()->set('services.midtrans.server_key', 'SB-Mid-server-test-key');
    config()->set('services.midtrans.client_key', 'SB-Mid-client-test-key');
    config()->set('services.midtrans.signature_secret_key', 'sandbox-signature-secret-for-tests');
    Http::preventStrayRequests();
});

function midtransSignature(string $orderId, string $statusCode, string $grossAmount): string
{
    return hash('sha512', $orderId.$statusCode.$grossAmount.config('services.midtrans.signature_secret_key'));
}

test('online submission snapshots room rates and approval issues a two hour payment bill', function () {
    $first = VillaUnit::factory()->create(['number' => 1, 'nightly_rate' => 700000]);
    $second = VillaUnit::factory()->create(['number' => 2, 'nightly_rate' => 900000]);
    $customer = User::factory()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($customer)->post(route('reservations.store'), [
        'check_in' => '2030-03-10',
        'check_out' => '2030-03-12',
        'unit_ids' => [$first->id, $second->id],
        'total_amount' => 1000,
    ])->assertSessionHasNoErrors();

    $reservation = Reservation::query()->with('units')->sole();
    expect($reservation->total_amount)->toBe(3200000);
    expect($reservation->units->pluck('pivot.nightly_rate', 'id')->all())
        ->toBe([$first->id => 700000, $second->id => 900000]);

    $first->update(['nightly_rate' => 1500000]);

    $this->actingAs($admin)->post(route('admin.reservations.status', $reservation), ['status' => 'confirmed'])
        ->assertSessionHasNoErrors();

    $payment = $reservation->refresh()->payment;
    expect($payment)->not->toBeNull()
        ->and($payment->amount)->toBe(3200000)
        ->and($payment->status)->toBe(PaymentStatus::Unpaid)
        ->and($payment->expires_at->equalTo(now()->addHours(2)))->toBeTrue();
});

test('only the owning customer can checkout and repeated checkouts reuse the same snap session and deadline', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
            'token' => 'snap-token-123',
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-123',
        ], 201),
        'https://api.sandbox.midtrans.com/v2/*/status' => Http::response(['status_code' => '404'], 404),
    ]);

    $customer = User::factory()->create();
    $other = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $reservation = Reservation::factory()->create([
        'source' => 'online',
        'created_by' => $customer->id,
        'status' => ReservationStatus::Confirmed,
        'total_amount' => 1500000,
    ]);
    $originalDeadline = now()->addHours(2);
    $payment = Payment::factory()->create([
        'reservation_id' => $reservation->id,
        'amount' => 1500000,
        'expires_at' => $originalDeadline,
    ]);

    $this->actingAs($other)->post(route('reservations.payments.checkout', $reservation))->assertNotFound();
    $this->actingAs($admin)->post(route('reservations.payments.checkout', $reservation))->assertForbidden();

    $this->actingAs($customer)
        ->post(route('reservations.payments.checkout', $reservation))
        ->assertRedirect('https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-123');

    $payment->refresh();
    expect($payment->snap_token)->toBe('snap-token-123')
        ->and($payment->redirect_url)->toBe('https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-123');

    $this->travel(30)->minutes();
    $this->post(route('reservations.payments.checkout', $reservation))
        ->assertRedirect('https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-123');

    expect(Http::recorded(fn (HttpRequest $request) => $request->method() === 'POST')->count())->toBe(1);
    Http::assertSent(function (HttpRequest $request) use ($originalDeadline): bool {
        if ($request->method() !== 'POST') {
            return false;
        }

        $expiry = $request['expiry'];

        return $request['transaction_details']['gross_amount'] === 1500000
            && Carbon::parse($expiry['start_time'])->addMinutes($expiry['duration'])->equalTo($originalDeadline)
            && in_array('other_qris', $request['enabled_payments'], true);
    });
    expect($payment->refresh()->expires_at->equalTo($originalDeadline))->toBeTrue();
});

test('webhook and status refresh verify signature and amount while browser callbacks never mark payments paid', function () {
    Http::preventStrayRequests();
    $providerStatus = 'pending';
    Http::fake(function (HttpRequest $request) use (&$providerStatus) {
        $orderId = str_contains($request->url(), 'ORDER-WEBHOOK-1') || str_contains($request->url(), 'tx-webhook-1') ? 'ORDER-WEBHOOK-1' : 'ORDER-REFRESH-1';

        return Http::response([
            'status_code' => $providerStatus === 'pending' ? '201' : '200',
            'order_id' => $orderId,
            'transaction_id' => $orderId === 'ORDER-WEBHOOK-1' ? 'tx-webhook-1' : 'tx-refresh-1',
            'transaction_status' => $providerStatus,
            'fraud_status' => 'accept',
            'payment_type' => $orderId === 'ORDER-WEBHOOK-1' ? 'gopay' : 'qris',
            'gross_amount' => '1200000.00',
        ]);
    });

    $customer = User::factory()->create();
    $room = VillaUnit::factory()->create();
    $reservation = Reservation::factory()->hasAttached($room, [], 'units')->create([
        'source' => 'online',
        'created_by' => $customer->id,
        'status' => ReservationStatus::Confirmed,
        'total_amount' => 1200000,
        'check_in' => '2030-03-10',
        'check_out' => '2030-03-12',
    ]);
    $payment = Payment::factory()->create([
        'reservation_id' => $reservation->id,
        'order_id' => 'ORDER-WEBHOOK-1',
        'amount' => 1200000,
    ]);

    $this->actingAs($customer)
        ->get(route('reservations.show', ['reservation' => $reservation, 'transaction_status' => 'settlement']))
        ->assertOk();
    expect($payment->refresh()->status)->toBe(PaymentStatus::Unpaid);

    $this->postJson(route('midtrans.notifications'), [
        'order_id' => 'ORDER-WEBHOOK-1',
        'status_code' => '200',
        'gross_amount' => '1200000.00',
        'transaction_status' => 'settlement',
        'signature_key' => 'forged-signature',
    ])->assertForbidden();
    expect($payment->refresh()->status)->toBe(PaymentStatus::Unpaid);

    $this->postJson(route('midtrans.notifications'), [
        'order_id' => 'ORDER-WEBHOOK-1',
        'status_code' => '200',
        'gross_amount' => '900000.00',
        'transaction_status' => 'settlement',
        'signature_key' => midtransSignature('ORDER-WEBHOOK-1', '200', '900000.00'),
    ])->assertUnprocessable();
    expect($payment->refresh()->status)->toBe(PaymentStatus::Unpaid);

    $notification = [
        'order_id' => 'ORDER-WEBHOOK-1',
        'status_code' => '200',
        'gross_amount' => '1200000.00',
        'transaction_status' => 'settlement',
        'transaction_id' => 'tx-webhook-1',
        'payment_type' => 'gopay',
        'signature_key' => midtransSignature('ORDER-WEBHOOK-1', '200', '1200000.00'),
    ];
    $this->postJson(route('midtrans.notifications'), $notification)->assertOk();
    expect($payment->refresh()->status)->toBe(PaymentStatus::Pending);
    $this->get(route('availability.index', ['check_in' => '2030-03-10', 'check_out' => '2030-03-12']))
        ->assertOk()
        ->assertViewHas('unavailable', [$room->id => true])
        ->assertSee('data-date="2030-03-10" data-status="pending_payment"', false);
    $providerStatus = 'settlement';
    $this->postJson(route('midtrans.notifications'), $notification)->assertOk();
    $providerStatus = 'pending';
    $this->postJson(route('midtrans.notifications'), $notification)->assertOk();

    $payment->refresh();
    expect($payment->status)->toBe(PaymentStatus::Paid)
        ->and($payment->payment_type)->toBe('gopay')
        ->and($payment->paid_at)->not->toBeNull();

    $this->get(route('availability.index', ['check_in' => '2030-03-10', 'check_out' => '2030-03-12']))
        ->assertOk()
        ->assertViewHas('unavailable', [$room->id => true])
        ->assertSee('data-date="2030-03-10" data-status="occupied"', false);

    $providerStatus = 'settlement';
    $refreshReservation = Reservation::factory()->create([
        'source' => 'online',
        'created_by' => $customer->id,
        'status' => ReservationStatus::Confirmed,
        'total_amount' => 1200000,
    ]);
    $refreshPayment = Payment::factory()->create([
        'reservation_id' => $refreshReservation->id,
        'order_id' => 'ORDER-REFRESH-1',
        'amount' => 1200000,
        'snap_token' => 'refresh-token',
    ]);

    $this->actingAs($customer)
        ->post(route('reservations.payments.refresh', $refreshReservation))
        ->assertRedirect(route('reservations.show', $refreshReservation));

    expect($refreshPayment->refresh()->status)->toBe(PaymentStatus::Paid)
        ->and($refreshPayment->payment_type)->toBe('qris');
});

test('reconciliation expires unpaid bills releases rooms and flags late settlements after cancellation', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://api.sandbox.midtrans.com/v2/ORDER-EXPIRE-1/status' => Http::response([
            'status_code' => '404',
            'status_message' => "Transaction doesn't exist.",
        ], 404),
        'https://app.sandbox.midtrans.com/snap/v1/transactions/snap-expire-1/cancel' => Http::response([
            'canceled_at' => '2030-03-05 14:05:00 +0700',
            'status_code' => '200',
        ], 200),
        'https://api.sandbox.midtrans.com/v2/ORDER-SETTLED-1/status' => Http::response([
            'status_code' => '200',
            'order_id' => 'ORDER-SETTLED-1',
            'transaction_id' => 'tx-settled-1',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
            'gross_amount' => '1200000.00',
        ], 200),
    ]);

    $room = VillaUnit::factory()->create();
    $unpaidReservation = Reservation::factory()->hasAttached($room, [], 'units')->create([
        'source' => 'online',
        'status' => ReservationStatus::Confirmed,
        'check_in' => '2030-03-10',
        'check_out' => '2030-03-12',
    ]);
    $unpaidPayment = Payment::factory()->create([
        'reservation_id' => $unpaidReservation->id,
        'order_id' => 'ORDER-EXPIRE-1',
        'snap_token' => 'snap-expire-1',
        'expires_at' => now()->subMinute(),
    ]);

    $paidReservation = Reservation::factory()->create([
        'source' => 'online',
        'status' => ReservationStatus::Confirmed,
        'check_in' => '2030-03-15',
        'check_out' => '2030-03-17',
    ]);
    $paidPayment = Payment::factory()->create([
        'reservation_id' => $paidReservation->id,
        'order_id' => 'ORDER-SETTLED-1',
        'amount' => 1200000,
        'snap_token' => 'settled-token',
        'expires_at' => now()->subMinute(),
    ]);

    $this->artisan('app:reconcile-payments')->assertSuccessful();

    expect($unpaidPayment->refresh()->status)->toBe(PaymentStatus::Expired)
        ->and($unpaidReservation->refresh()->status)->toBe(ReservationStatus::Cancelled)
        ->and($paidPayment->refresh()->status)->toBe(PaymentStatus::Paid)
        ->and($paidReservation->refresh()->status)->toBe(ReservationStatus::Confirmed);

    $this->get(route('availability.index', ['check_in' => '2030-03-10', 'check_out' => '2030-03-12']))
        ->assertOk()
        ->assertViewHas('unavailable', [])
        ->assertSee('data-date="2030-03-10" data-status="available"', false);

    $cancelledReservation = Reservation::factory()->hasAttached($room, [], 'units')->create([
        'source' => 'online',
        'status' => ReservationStatus::Cancelled,
        'check_in' => '2030-03-20',
        'check_out' => '2030-03-22',
    ]);
    $latePayment = Payment::factory()->create([
        'reservation_id' => $cancelledReservation->id,
        'order_id' => 'ORDER-LATE-1',
        'amount' => 1200000,
        'status' => PaymentStatus::Expired,
    ]);

    Http::fake([
        'https://api.sandbox.midtrans.com/v2/ORDER-LATE-1/status' => Http::response([
            'status_code' => '200', 'order_id' => 'ORDER-LATE-1', 'transaction_id' => 'tx-late-1',
            'transaction_status' => 'settlement', 'fraud_status' => 'accept',
            'payment_type' => 'gopay', 'gross_amount' => '1200000.00',
        ]),
    ]);

    $this->postJson(route('midtrans.notifications'), [
        'order_id' => 'ORDER-LATE-1',
        'status_code' => '200',
        'gross_amount' => '1200000.00',
        'transaction_status' => 'settlement',
        'transaction_id' => 'tx-late-1',
        'payment_type' => 'gopay',
        'signature_key' => midtransSignature('ORDER-LATE-1', '200', '1200000.00'),
    ])->assertOk();

    expect($cancelledReservation->refresh()->status)->toBe(ReservationStatus::Cancelled)
        ->and($latePayment->refresh()->status)->toBe(PaymentStatus::RefundPending);
});

test('cancelling paid bookings triggers refund workflows and enforces role permissions', function () {
    Http::preventStrayRequests();
    $refundRequested = false;
    $refundConfirmed = false;

    Http::fake(function (HttpRequest $request) use (&$refundRequested, &$refundConfirmed) {
        if (str_contains($request->url(), 'tx-va-1')) {
            return Http::response([
                'status_code' => '200', 'order_id' => 'ORDER-VA-1', 'transaction_id' => 'tx-va-1',
                'transaction_status' => 'settlement', 'fraud_status' => 'accept', 'payment_type' => 'bank_transfer',
                'gross_amount' => '1200000.00',
            ]);
        }

        $base = [
            'status_code' => '200', 'order_id' => 'ORDER-GOPAY-1', 'transaction_id' => 'tx-gopay-1',
            'fraud_status' => 'accept', 'payment_type' => 'gopay', 'gross_amount' => '2400000.00',
        ];

        if (str_ends_with($request->url(), '/refund')) {
            $refundRequested = true;

            return Http::response($base + ['transaction_status' => 'refund']);
        }

        if ($refundRequested) {
            $details = ['refund_amount' => '2400000.00', 'refund_key' => 'RF-ORDER-GOPAY-1'];

            if ($refundConfirmed) {
                $details['bank_confirmed_at'] = '2030-03-05 12:00:00';
            }

            return Http::response($base + [
                'transaction_status' => 'refund', 'refund_amount' => '2400000.00', 'refunds' => [$details],
            ]);
        }

        return Http::response($base + ['transaction_status' => 'settlement']);
    });

    $customer = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->owner()->create();
    $room = VillaUnit::factory()->create();

    $gopayReservation = Reservation::factory()->hasAttached($room, [], 'units')->create([
        'source' => 'online',
        'created_by' => $customer->id,
        'status' => ReservationStatus::Confirmed,
        'check_in' => '2030-03-10',
        'check_out' => '2030-03-12',
    ]);
    $gopayPayment = Payment::factory()->create([
        'reservation_id' => $gopayReservation->id,
        'order_id' => 'ORDER-GOPAY-1',
        'amount' => 2400000,
        'transaction_id' => 'tx-gopay-1',
        'status' => PaymentStatus::Paid,
        'payment_type' => 'gopay',
        'paid_at' => now()->subMinutes(10),
    ]);

    $this->actingAs($customer)->post(route('reservations.cancel', $gopayReservation))
        ->assertSessionHasNoErrors();

    expect($gopayReservation->refresh()->status)->toBe(ReservationStatus::Cancelled)
        ->and($gopayPayment->refresh()->status)->toBe(PaymentStatus::RefundPending);

    $this->actingAs($owner)->get(route('owner.payments.index'))
        ->assertOk()
        ->assertSee('2.400.000')
        ->assertDontSee('ORDER-GOPAY-1');
    $this->get(route('admin.payments.index'))->assertForbidden();
    $this->post(route('admin.payments.refund', $gopayPayment))->assertForbidden();

    $this->actingAs($admin)->get(route('admin.payments.index'))
        ->assertOk()
        ->assertSee('ORDER-GOPAY-1');

    $this->post(route('admin.payments.refund', $gopayPayment))
        ->assertRedirect(route('admin.reservations.show', $gopayReservation))
        ->assertSessionHasNoErrors();

    expect($gopayPayment->refresh()->status)->toBe(PaymentStatus::RefundPending)
        ->and($gopayPayment->refund_method)->toBe('midtrans')
        ->and($gopayPayment->refunded_by)->toBe($admin->id);

    $this->from(route('admin.reservations.show', $gopayReservation))
        ->post(route('admin.payments.refund', $gopayPayment))
        ->assertSessionHasNoErrors();

    $refundConfirmed = true;
    $this->post(route('admin.payments.refresh', $gopayPayment))->assertSessionHasNoErrors();
    expect($gopayPayment->refresh()->status)->toBe(PaymentStatus::Refunded);

    expect(Http::recorded(fn (HttpRequest $request) => str_ends_with($request->url(), '/refund'))->count())->toBe(1);
    Http::assertSent(fn (HttpRequest $request): bool => str_contains($request->url(), '/tx-gopay-1/refund')
        && $request['amount'] === 2400000);

    $vaReservation = Reservation::factory()->hasAttached($room, [], 'units')->create([
        'source' => 'online',
        'created_by' => $customer->id,
        'status' => ReservationStatus::Cancelled,
    ]);
    $vaPayment = Payment::factory()->create([
        'reservation_id' => $vaReservation->id,
        'order_id' => 'ORDER-VA-1',
        'transaction_id' => 'tx-va-1',
        'amount' => 1200000,
        'status' => PaymentStatus::RefundPending,
        'payment_type' => 'bank_transfer',
        'paid_at' => now()->subMinute(),
    ]);

    $this->post(route('admin.payments.refund.manual', $vaPayment), ['refund_reference' => 'TRF-BCA-9988'])
        ->assertRedirect(route('admin.reservations.show', $vaReservation))
        ->assertSessionHasNoErrors();

    expect($vaPayment->refresh()->status)->toBe(PaymentStatus::Refunded)
        ->and($vaPayment->refund_method)->toBe('manual')
        ->and($vaPayment->refund_reference)->toBe('TRF-BCA-9988')
        ->and($vaPayment->refunded_by)->toBe($admin->id);
});

test('rooms without a positive price cannot be reserved online', function () {
    $customer = User::factory()->create();
    $room = VillaUnit::factory()->create(['nightly_rate' => null]);

    $this->actingAs($customer)->postJson(route('reservations.store'), [
        'check_in' => '2030-03-10',
        'check_out' => '2030-03-12',
        'unit_ids' => [$room->id],
    ])->assertUnprocessable()->assertJsonValidationErrors('unit_ids');

    $this->assertDatabaseCount('reservations', 0);
    Http::assertNothingSent();
});

test('an ambiguous cancellation does not release a confirmed room and H-2 cannot call the gateway', function () {
    $customer = User::factory()->create();
    $room = VillaUnit::factory()->create();
    $reservation = Reservation::factory()->hasAttached($room, [], 'units')->create([
        'source' => 'online', 'created_by' => $customer->id,
        'status' => ReservationStatus::Confirmed, 'check_in' => '2030-03-10', 'check_out' => '2030-03-12',
    ]);
    $payment = Payment::factory()->create([
        'reservation_id' => $reservation->id, 'order_id' => 'ORDER-AMBIGUOUS',
        'snap_token' => 'ambiguous-token', 'expires_at' => now()->addHours(2),
    ]);

    Http::fake([
        'https://api.sandbox.midtrans.com/v2/ORDER-AMBIGUOUS/status' => Http::response(['status_code' => '404'], 404),
        'https://app.sandbox.midtrans.com/snap/v1/transactions/ambiguous-token/cancel' => Http::response([
            'error_messages' => ['Transaction is on progress'],
        ], 409),
    ]);

    $this->actingAs($customer)->postJson(route('reservations.cancel', $reservation))
        ->assertUnprocessable()->assertJsonValidationErrors('status');

    expect($reservation->refresh()->status)->toBe(ReservationStatus::Confirmed);
    expect($payment->refresh()->status)->toBe(PaymentStatus::Unpaid);

    $this->travelTo(Carbon::parse('2030-03-08 00:00:00', 'Asia/Makassar'));
    $sent = Http::recorded()->count();

    $this->postJson(route('reservations.cancel', $reservation))
        ->assertUnprocessable()->assertJsonValidationErrors('status');

    Http::assertSentCount($sent);
    expect($reservation->refresh()->status)->toBe(ReservationStatus::Confirmed);
});

test('an outage at the payment deadline preserves occupancy and never confirms payment from an invalid amount', function () {
    $customer = User::factory()->create();
    $room = VillaUnit::factory()->create();
    $reservation = Reservation::factory()->hasAttached($room, [], 'units')->create([
        'source' => 'online', 'created_by' => $customer->id,
        'status' => ReservationStatus::Confirmed, 'check_in' => '2030-03-10', 'check_out' => '2030-03-12',
    ]);
    $payment = Payment::factory()->create([
        'reservation_id' => $reservation->id, 'order_id' => 'ORDER-OUTAGE',
        'snap_token' => 'outage-token', 'expires_at' => now()->subMinutes(10),
    ]);
    $providerAvailable = false;

    Http::fake(function () use (&$providerAvailable) {
        if (! $providerAvailable) {
            return Http::response(['status_code' => '500'], 500);
        }

        return Http::response([
            'status_code' => '200', 'order_id' => 'ORDER-OUTAGE', 'transaction_id' => 'tx-outage',
            'transaction_status' => 'settlement', 'fraud_status' => 'accept', 'payment_type' => 'gopay',
            'gross_amount' => '10000.00',
        ]);
    });

    $this->artisan('app:reconcile-payments')->assertFailed();
    expect($reservation->refresh()->status)->toBe(ReservationStatus::Confirmed);
    expect($payment->refresh()->status)->toBe(PaymentStatus::Unpaid);

    $providerAvailable = true;
    $this->actingAs($customer)->postJson(route('reservations.payments.refresh', $reservation))
        ->assertUnprocessable()->assertJsonValidationErrors('payment');

    expect($payment->refresh()->status)->toBe(PaymentStatus::Unpaid);
    $this->get(route('availability.index', ['check_in' => '2030-03-10', 'check_out' => '2030-03-12']))
        ->assertViewHas('unavailable', [$room->id => true]);
});

test('a failed payment can reuse its active Snap session and its original deadline', function () {
    $customer = User::factory()->create();
    $reservation = Reservation::factory()->create([
        'source' => 'online', 'created_by' => $customer->id, 'status' => ReservationStatus::Confirmed,
        'total_amount' => 1200000,
    ]);
    $payment = Payment::factory()->create([
        'reservation_id' => $reservation->id, 'order_id' => 'ORDER-RETRY',
        'snap_token' => 'retry-token', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/retry-token',
        'expires_at' => now()->addHour(),
    ]);

    Http::fake([
        'https://api.sandbox.midtrans.com/v2/ORDER-RETRY/status' => Http::response([
            'status_code' => '202', 'order_id' => 'ORDER-RETRY', 'transaction_id' => 'failed-attempt',
            'transaction_status' => 'deny', 'fraud_status' => 'deny', 'gross_amount' => '1200000.00',
        ]),
    ]);

    $this->actingAs($customer)->post(route('reservations.payments.checkout', $reservation))
        ->assertRedirect($payment->redirect_url);

    expect($payment->refresh()->status)->toBe(PaymentStatus::Failed);
    Http::assertSentCount(1);
});

test('recent expired checkout sessions are reconciled for late payments even without a webhook', function () {
    $room = VillaUnit::factory()->create();
    $reservation = Reservation::factory()->hasAttached($room, [], 'units')->create([
        'source' => 'online', 'status' => ReservationStatus::Cancelled,
    ]);
    $payment = Payment::factory()->create([
        'reservation_id' => $reservation->id, 'order_id' => 'ORDER-LATE-POLL',
        'status' => PaymentStatus::Expired, 'snap_token' => 'late-poll-token', 'expires_at' => now()->subHour(),
    ]);
    Http::fake([
        'https://api.sandbox.midtrans.com/v2/ORDER-LATE-POLL/status' => Http::response([
            'status_code' => '200', 'order_id' => 'ORDER-LATE-POLL', 'transaction_id' => 'tx-late-poll',
            'transaction_status' => 'settlement', 'fraud_status' => 'accept', 'gross_amount' => '1200000.00',
            'payment_type' => 'bank_transfer',
        ]),
    ]);

    $this->artisan('app:reconcile-payments')->assertSuccessful();

    expect($payment->refresh()->status)->toBe(PaymentStatus::RefundPending);
    expect($reservation->refresh()->status)->toBe(ReservationStatus::Cancelled);
});
