<?php

namespace App\Http\Controllers\Admin;

use App\Actions\CreateOfflineReservation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreOfflineReservationRequest;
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
}
