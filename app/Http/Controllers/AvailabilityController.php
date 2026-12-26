<?php

namespace App\Http\Controllers;

use App\Http\Requests\AvailabilityRequest;
use App\Models\RoomBlock;
use App\Models\VillaUnit;
use App\Services\VillaAvailability;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AvailabilityController extends Controller
{
    public function __invoke(AvailabilityRequest $request, VillaAvailability $availability): View
    {
        $today = today(config('app.villa_timezone'));
        $admin = $request->routeIs('admin.schedule');
        $staff = $admin || $request->routeIs('owner.schedule');
        $checkIn = $staff ? null : $request->validated('check_in');
        $checkOut = $staff ? null : $request->validated('check_out');
        $monthKey = $request->validated('month') ?? substr($checkIn ?? $today->toDateString(), 0, 7);
        $month = Carbon::parse($monthKey.'-01', $today->timezone)->locale(app()->getLocale());
        $guests = $staff ? null : $request->validated('guests');
        $units = VillaUnit::query()->orderBy('number')->get(['id', 'name', 'capacity', 'nightly_rate']);
        $nextMonth = $month->copy()->addMonth();
        $reservations = $availability->reservations($month->toDateString(), $nextMonth->toDateString(), $admin, $checkIn, $checkOut);

        return view('availability.calendar', [
            'maintenanceBlocks' => $admin ? RoomBlock::overlapping($month->toDateString(), $nextMonth->toDateString())
                ->with('unit:id,name')->orderBy('starts_on')->orderBy('id')->get() : collect(),
            'admin' => $admin,
            'staff' => $staff,
            'units' => $units,
            'reservations' => $admin ? $reservations : collect(),
            'calendar' => $availability->calendar($month, $units, $reservations, $staff),
            'monthLabel' => $month->translatedFormat('F Y'),
            'today' => $today->toDateString(),
            'guests' => $guests,
            'checkIn' => $checkIn,
            'checkOut' => $checkOut,
            'unavailable' => $checkIn === null || $checkOut === null ? [] : $availability->occupiedUnits($reservations, $checkIn, $checkOut),
            'previousMonth' => $monthKey > ($staff ? '1000-01' : $today->format('Y-m'))
                ? $month->copy()->subMonth()->format('Y-m')
                : null,
            'nextMonth' => $nextMonth->format('Y-m') < '9999-01' ? $nextMonth->format('Y-m') : null,
        ]);
    }
}
