<?php

namespace App\Http\Controllers;

use App\Actions\CreateOnlineReservation;
use App\Actions\UpdateOnlineReservationStatus;
use App\Enums\ReservationStatus;
use App\Http\Requests\AvailabilityRequest;
use App\Http\Requests\StoreOnlineReservationRequest;
use App\Models\Reservation;
use App\Models\VillaUnit;
use App\Services\MidtransException;
use App\Services\VillaAvailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerReservationController extends Controller
{
    public function index(Request $request): View
    {
        return view('reservations.index', [
            'reservations' => Reservation::query()
                ->where('source', 'online')
                ->where('created_by', $request->user()->getKey())
                ->with(['units:id,name', 'payment:id,reservation_id,status'])
                ->latest()
                ->orderByDesc('id')
                ->paginate(15),
        ]);
    }

    public function create(AvailabilityRequest $request, VillaAvailability $availability): View
    {
        $checkIn = $request->validated('check_in');
        $checkOut = $request->validated('check_out');
        $unavailable = [];

        if ($checkIn !== null && $checkOut !== null) {
            $reservations = $availability->reservations($checkIn, $checkOut, false, null, null);
            $unavailable = $availability->occupiedUnits($reservations, $checkIn, $checkOut);
        }

        return view('reservations.create', [
            'units' => VillaUnit::query()->orderBy('number')->get(['id', 'name', 'capacity', 'nightly_rate']),
            'unavailable' => $unavailable,
            'checkIn' => $checkIn,
            'checkOut' => $checkOut,
            'guests' => $request->validated('guests'),
            'today' => today(config('app.villa_timezone'))->toDateString(),
        ]);
    }

    public function store(StoreOnlineReservationRequest $request, CreateOnlineReservation $create): RedirectResponse
    {
        $data = $request->validated();

        $reservation = $create->handle(
            $request->user(),
            $data['check_in'],
            $data['check_out'],
            array_map('intval', $data['unit_ids']),
            isset($data['guests']) ? (int) $data['guests'] : null,
        );

        return redirect()->route('reservations.show', $reservation)
            ->with('status', 'Pengajuan reservasi berhasil dikirim. Menunggu konfirmasi admin.');
    }

    public function show(Request $request, Reservation $reservation): View
    {
        abort_unless($reservation->belongsToCustomer($request->user()), 404);

        return view('reservations.show', [
            'reservation' => $reservation->load(['units:id,name', 'payment', 'stayReview']),
            'canFeedback' => Reservation::openForFeedback()->whereKey($reservation->id)->exists(),
            'canReview' => Reservation::reviewableToday()->whereKey($reservation->id)->exists(),
        ]);
    }

    public function cancel(Request $request, Reservation $reservation, UpdateOnlineReservationStatus $update): RedirectResponse
    {
        abort_unless($reservation->belongsToCustomer($request->user()), 404);

        try {
            $update->handle($reservation, ReservationStatus::Cancelled, $request->user());
        } catch (MidtransException) {
            throw ValidationException::withMessages(['status' => __('Pembatalan belum dapat diverifikasi oleh Midtrans. Silakan coba lagi.')]);
        }

        return redirect()->route('reservations.show', $reservation)
            ->with('status', 'Reservasi berhasil dibatalkan.');
    }
}
