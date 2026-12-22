<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportPeriodRequest;
use App\Services\ReportService;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function reservations(ReportPeriodRequest $request, ReportService $reports): View
    {
        $period = $reports->period(...$this->dates($request));
        $isAdmin = $request->user()->isAdmin();

        return view('reports.reservations', [
            'isAdmin' => $isAdmin,
            'period' => $period,
            'summary' => $reports->reservationSummary($period),
            'reservations' => $reports->reservationList($period, $isAdmin),
        ]);
    }

    public function payments(ReportPeriodRequest $request, ReportService $reports): View
    {
        $period = $reports->period(...$this->dates($request));

        return view('reports.payments', [
            'isAdmin' => $request->user()->isAdmin(),
            'period' => $period,
            'summary' => $reports->paymentSummary($period),
            'payments' => $reports->paymentList($period),
        ]);
    }

    /** @return array{?string, ?string} */
    private function dates(ReportPeriodRequest $request): array
    {
        $dates = $request->validated();

        return [$dates['start_date'] ?? null, $dates['end_date'] ?? null];
    }
}
