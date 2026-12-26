<?php

namespace App\Http\Controllers\Admin;

use App\Actions\CorrectOfflineReservation;
use App\Actions\CreateOfflineReservation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CancelOfflineReservationRequest;
use App\Http\Requests\Admin\StoreOfflineReservationRequest;
use App\Models\Reservation;
use Illuminate\Http\RedirectResponse;

class OfflineReservationController extends Controller
{
    public function __invoke(StoreOfflineReservationRequest $request, CreateOfflineReservation $create): RedirectResponse
    {
        $data = $request->validated();

        $create->handle(
            $request->user(),
            $data['guest_name'],
            $data['check_in'],
            $data['check_out'],
            array_map('intval', $data['unit_ids']),
        );

        return redirect()->route('admin.schedule', ['month' => substr($data['check_in'], 0, 7)])
            ->with('status', 'Reservasi offline berhasil disimpan.');
    }

    public function update(StoreOfflineReservationRequest $request, Reservation $reservation, CorrectOfflineReservation $correct): RedirectResponse
    {
        $correct->handle($request->user(), $reservation, $request->integer('version'), $request->validated());

        return to_route('admin.reservations.show', $reservation)->with('status', 'Perubahan reservasi offline berhasil disimpan.');
    }

    public function cancel(CancelOfflineReservationRequest $request, Reservation $reservation, CorrectOfflineReservation $correct): RedirectResponse
    {
        $correct->handle($request->user(), $reservation, $request->integer('version'), null);

        return to_route('admin.reservations.show', $reservation)->with('status', 'Reservasi offline dibatalkan. Kamar telah dilepas.');
    }
}
