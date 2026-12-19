<?php

namespace App\Http\Controllers;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $reservations = Reservation::query()
            ->where('source', 'online')
            ->where('created_by', $user->getKey());

        return view('customer-dashboard', [
            'user' => $user,
            'recentReservations' => $user->isUser()
                ? (clone $reservations)->with('units:id,name')->latest()->orderByDesc('id')->limit(5)->get()
                : collect(),
            'pendingReservationsCount' => $user->isUser()
                ? (clone $reservations)->where('status', ReservationStatus::Pending->value)->count()
                : 0,
        ]);
    }
}
