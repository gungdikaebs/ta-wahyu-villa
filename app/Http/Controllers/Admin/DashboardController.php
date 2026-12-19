<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\User;
use App\Models\VillaUnit;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the administrator dashboard.
     */
    public function __invoke(Request $request): View
    {
        $today = today(config('app.villa_timezone'))->toDateString();

        return view('admin.dashboard', [
            'user' => $request->user(),
            'totalCustomers' => User::query()->where('role', UserRole::User->value)->count(),
            'totalUnits' => VillaUnit::query()->count(),
            'upcomingReservationsCount' => Reservation::query()
                ->where('check_out', '>', $today)
                ->count(),
            'units' => VillaUnit::query()
                ->orderBy('number')
                ->get(['id', 'number', 'name', 'capacity', 'nightly_rate']),
            'recentReservations' => Reservation::query()
                ->with('units:id,name')
                ->where('check_out', '>=', $today)
                ->orderBy('check_in')
                ->limit(5)
                ->get(['id', 'guest_name', 'source', 'check_in', 'check_out']),
        ]);
    }
}
