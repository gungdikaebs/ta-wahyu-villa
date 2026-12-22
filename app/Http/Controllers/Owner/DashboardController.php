<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(ReportService $reports): View
    {
        $period = $reports->period();

        return view('owner.dashboard', [
            'period' => $period,
            'reservationSummary' => $reports->reservationSummary($period),
            'paymentSummary' => $reports->paymentSummary($period),
        ]);
    }
}
