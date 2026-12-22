<?php

use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Models\VillaUnit;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2030-03-31 17:00:00', 'UTC'));
});

test('report routes are accessible only to the corresponding staff role', function (string $routeName, string $role) {
    $url = route($routeName);
    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => $role === 'admin' ? 'owner' : 'admin']))->get($url)->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => $role]))->get($url)->assertOk();
})->with([
    ['admin.reports.reservations', 'admin'],
    ['admin.reports.payments', 'admin'],
    ['owner.reports.reservations', 'owner'],
    ['owner.reports.payments', 'owner'],
]);

test('reservation reports use check-in dates and count a two-room reservation once', function () {
    $first = VillaUnit::factory()->create(['number' => 1, 'name' => 'Kamar Melati']);
    $second = VillaUnit::factory()->create(['number' => 2, 'name' => 'Kamar Kenanga']);
    $online = Reservation::factory()->hasAttached([$first, $second], [], 'units')->create([
        'source' => 'online', 'guest_name' => 'Tamu Rahasia Dua Kamar',
        'status' => ReservationStatus::Confirmed, 'check_in' => '2030-04-01', 'check_out' => '2030-04-03',
    ]);
    $offline = Reservation::factory()->hasAttached($first, [], 'units')->create([
        'source' => 'offline', 'guest_name' => 'Tamu Offline', 'check_in' => '2030-04-30', 'check_out' => '2030-05-02',
    ]);
    $pending = Reservation::factory()->hasAttached($second, [], 'units')->create([
        'source' => 'online', 'status' => ReservationStatus::Pending, 'check_in' => '2030-04-10', 'check_out' => '2030-04-12',
    ]);
    $rejected = Reservation::factory()->create([
        'source' => 'online', 'status' => ReservationStatus::Rejected, 'check_in' => '2030-04-11', 'check_out' => '2030-04-13',
    ]);
    $cancelled = Reservation::factory()->create([
        'source' => 'online', 'status' => ReservationStatus::Cancelled, 'check_in' => '2030-04-20', 'check_out' => '2030-04-23',
    ]);
    Reservation::factory()->create(['check_in' => '2030-03-31', 'check_out' => '2030-04-04']);
    Reservation::factory()->create(['check_in' => '2030-05-01', 'check_out' => '2030-05-03']);

    $period = ['start_date' => '2030-04-01', 'end_date' => '2030-04-30'];
    $expected = ['total' => 5, 'online' => 4, 'offline' => 1, 'pending' => 1, 'confirmed' => 2, 'rejected' => 1, 'cancelled' => 1];
    $expectedIds = [$online->id, $offline->id, $pending->id, $rejected->id, $cancelled->id];
    $owner = User::factory()->owner()->create();
    $this->actingAs($owner)->get(route('owner.reports.reservations', $period))
        ->assertOk()->assertViewHas('period', $period)->assertViewHas('summary', $expected)
        ->assertViewHas('reservations', function ($rows) use ($expectedIds, $online): bool {
            $record = $rows->getCollection()->firstWhere('id', $online->id);

            return $rows->total() === 5 && $rows->getCollection()->pluck('id')->sort()->values()->all() === $expectedIds
                && $record->units->count() === 2 && ! array_key_exists('guest_name', $record->getAttributes());
        })
        ->assertSee('Kamar Melati')->assertSee('Kamar Kenanga')->assertDontSee('Tamu Rahasia Dua Kamar')
        ->assertDontSee('Tamu Offline')->assertDontSee(route('admin.reservations.show', $online));

    $this->actingAs(User::factory()->admin()->create())->get(route('admin.reports.reservations', $period))
        ->assertOk()->assertViewHas('summary', $expected)->assertSee('Tamu Rahasia Dua Kamar')->assertSee('Tamu Offline');
    $this->actingAs($owner)->get(route('owner.dashboard'))
        ->assertOk()->assertViewHas('period', $period)->assertViewHas('reservationSummary', $expected)
        ->assertSee(route('owner.reports.reservations'))->assertDontSee('Tamu Rahasia Dua Kamar');
});

test('payment reports attribute receipts and confirmed refunds to their own WITA periods', function () {
    $previousReceipt = Payment::factory()->create([
        'amount' => 1200000, 'status' => PaymentStatus::Refunded, 'paid_at' => '2030-03-31 15:59:59', 'refunded_at' => '2030-03-31 16:00:00',
    ]);
    $start = Payment::factory()->create([
        'amount' => 2000000, 'status' => PaymentStatus::Paid, 'paid_at' => '2030-03-31 16:00:00',
        'snap_token' => 'PRIVATE-TOKEN-REPORT', 'order_id' => 'PRIVATE-ORDER-REPORT',
    ]);
    $end = Payment::factory()->create([
        'amount' => 3000000, 'status' => PaymentStatus::Paid, 'paid_at' => '2030-04-30 15:59:59',
    ]);
    $next = Payment::factory()->create([
        'amount' => 4000000, 'status' => PaymentStatus::Paid, 'paid_at' => '2030-04-30 16:00:00',
    ]);
    $both = Payment::factory()->create([
        'amount' => 500000, 'status' => PaymentStatus::Refunded, 'paid_at' => '2030-04-04 10:00:00', 'refunded_at' => '2030-04-10 10:00:00',
    ]);
    $pending = Payment::factory()->create([
        'amount' => 600000, 'status' => PaymentStatus::RefundPending, 'paid_at' => '2030-04-05 10:00:00',
    ]);
    $review = Payment::factory()->create([
        'amount' => 700000, 'status' => PaymentStatus::Review,
    ]);
    $previouslyPaidReview = Payment::factory()->create([
        'amount' => 800000, 'status' => PaymentStatus::Review, 'paid_at' => '2030-04-06 10:00:00',
    ]);
    $unpaid = Payment::factory()->create(['amount' => 9000000, 'status' => PaymentStatus::Unpaid]);
    $offline = Reservation::factory()->create(['source' => 'offline']);
    Payment::factory()->for($offline)->create([
        'amount' => 10000000, 'status' => PaymentStatus::Paid, 'paid_at' => '2030-04-05 00:00:00',
    ]);

    $period = ['start_date' => '2030-04-01', 'end_date' => '2030-04-30'];
    $expected = [
        'received_total' => 6900000, 'refunded_total' => 1700000, 'net_total' => 5200000,
        'received_count' => 5, 'refunded_count' => 2, 'refund_pending_count' => 1,
        'refund_pending_total' => 600000, 'review_count' => 2,
    ];
    $owner = User::factory()->owner()->create();
    $response = $this->actingAs($owner)->get(route('owner.reports.payments', $period))
        ->assertOk()->assertViewHas('summary', $expected)
        ->assertDontSee('PRIVATE-TOKEN-REPORT')->assertDontSee('PRIVATE-ORDER-REPORT')
        ->assertSee('6.900.000')->assertSee('1.700.000')->assertSee('5.200.000');
    $rows = $response->viewData('payments')->getCollection()->keyBy('id');
    expect($rows->keys()->sort()->values()->all())->toBe([$previousReceipt->id, $start->id, $end->id, $both->id, $pending->id, $previouslyPaidReview->id]);
    expect((bool) $rows[$previousReceipt->id]->received_in_period)->toBeFalse();
    expect((bool) $rows[$previousReceipt->id]->refunded_in_period)->toBeTrue();
    expect((bool) $rows[$both->id]->received_in_period)->toBeTrue();
    expect((bool) $rows[$both->id]->refunded_in_period)->toBeTrue();
    expect($rows->has($next->id))->toBeFalse();
    expect($rows->has($review->id))->toBeFalse();
    expect($rows->has($unpaid->id))->toBeFalse();
    expect($rows[$start->id]->getAttributes())->not->toHaveKeys(['snap_token', 'redirect_url', 'order_id', 'transaction_id']);

    $this->actingAs(User::factory()->admin()->create())->get(route('admin.reports.payments', $period))
        ->assertOk()->assertViewHas('summary', $expected);
    $this->actingAs($owner)->get(route('owner.dashboard'))->assertOk()->assertViewHas('paymentSummary', $expected);
    $this->get(route('owner.reports.payments', ['start_date' => '2030-03-01', 'end_date' => '2030-03-31']))
        ->assertOk()->assertViewHas('summary', fn ($summary) => $summary['received_total'] === 1200000 && $summary['refunded_total'] === 0);
});

test('report defaults use the current month in Bali and empty periods have zero totals', function () {
    $this->actingAs(User::factory()->owner()->create());
    $this->get(route('owner.reports.reservations'))
        ->assertOk()->assertViewHas('period', ['start_date' => '2030-04-01', 'end_date' => '2030-04-30'])
        ->assertViewHas('summary', ['total' => 0, 'online' => 0, 'offline' => 0, 'pending' => 0, 'confirmed' => 0, 'rejected' => 0, 'cancelled' => 0]);
    $this->get(route('owner.reports.payments'))
        ->assertOk()->assertViewHas('summary', [
            'received_total' => 0, 'refunded_total' => 0, 'net_total' => 0,
            'received_count' => 0, 'refunded_count' => 0, 'refund_pending_count' => 0,
            'refund_pending_total' => 0, 'review_count' => 0,
        ])->assertViewHas('payments', fn ($rows) => $rows->total() === 0);
});

test('report dates must be valid and both ends must form an ordered period', function (array $filter, string $field) {
    $owner = User::factory()->owner()->create();
    $this->actingAs($owner)->getJson(route('owner.reports.reservations', $filter))
        ->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    'invalid date' => [['start_date' => '2030-02-30', 'end_date' => '2030-03-01'], 'start_date'],
    'inverted range' => [['start_date' => '2030-04-30', 'end_date' => '2030-04-01'], 'end_date'],
    'missing end' => [['start_date' => '2030-04-01'], 'end_date'],
    'array input' => [['start_date' => ['2030-04-01'], 'end_date' => '2030-04-30'], 'start_date'],
]);

test('invalid web filter redirects to the clean report route and shows validation errors', function () {
    $this->actingAs(User::factory()->admin()->create());
    $route = route('admin.reports.payments');
    $this->from($route.'?start_date=invalid&end_date=2030-04-30')
        ->get(route('admin.reports.payments', ['start_date' => 'invalid', 'end_date' => '2030-04-30']))
        ->assertRedirect($route)->assertSessionHasErrors('start_date');
    $this->get($route)->assertOk();
});

test('array input redirects safely and the report can be opened again', function () {
    $owner = User::factory()->owner()->create();
    $route = route('owner.reports.payments');
    $this->actingAs($owner)->get(route('owner.reports.payments', ['start_date' => ['2030-04-01'], 'end_date' => '2030-04-30']))
        ->assertRedirect($route)->assertSessionHasErrors('start_date');
    $this->get($route)->assertOk();
});

test('reservation report pagination keeps date filters and full-period totals', function () {
    Reservation::factory()->count(16)->create(['check_in' => '2030-04-10', 'check_out' => '2030-04-12']);
    Reservation::factory()->create(['check_in' => '2030-05-01', 'check_out' => '2030-05-02']);
    $period = ['start_date' => '2030-04-01', 'end_date' => '2030-04-30'];
    $response = $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.reports.reservations', $period))
        ->assertOk()->assertViewHas('summary', fn ($summary) => $summary['total'] === 16)
        ->assertViewHas('reservations', fn ($rows) => $rows->total() === 16 && $rows->count() === 15);
    $nextPage = $response->viewData('reservations')->nextPageUrl();
    $this->get($nextPage)->assertOk()->assertViewHas('period', $period)
        ->assertViewHas('summary', fn ($summary) => $summary['total'] === 16)
        ->assertViewHas('reservations', fn ($rows) => $rows->count() === 1);
});
