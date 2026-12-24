<?php

namespace App\Http\Controllers;

use App\Models\VillaUnit;
use App\Services\VillaAvailability;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VillaCatalogController extends Controller
{
    public function __invoke(Request $request, VillaAvailability $availability): View
    {
        $units = VillaUnit::query()->orderBy('number')->get();

        if (! $request->routeIs('home')) {
            return view('villas.catalog', ['units' => $units]);
        }

        $month = today(config('app.villa_timezone'))->startOfMonth();
        $reservations = $availability->reservations(
            $month->toDateString(),
            $month->copy()->addMonth()->toDateString(),
            false,
            null,
            null,
        );

        return view('landing-page', [
            'units' => $units,
            'monthLabel' => $month->locale(app()->getLocale())->translatedFormat('F Y'),
            'calendar' => $availability->calendar($month, $units, $reservations, false),
        ]);
    }
}
