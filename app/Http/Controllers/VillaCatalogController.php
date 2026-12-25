<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\StayReview;
use App\Models\VillaUnit;
use App\Services\VillaAvailability;
use Carbon\CarbonImmutable;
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

        $summary = StayReview::published()->selectRaw('count(*) as total, avg(rating) as average')->first();
        $reviews = StayReview::published()
            ->join('reservations', 'reservations.id', '=', 'stay_reviews.reservation_id')
            ->orderByDesc('stay_reviews.moderated_at')->orderByDesc('stay_reviews.id')
            ->limit(3)->get(['rating', 'comment', 'guest_name', 'check_in'])
            ->map(function (StayReview $review): array {
                $parts = preg_split('/\s+/u', trim($review->guest_name), -1, PREG_SPLIT_NO_EMPTY);
                $author = $parts[0] ?? __('Tamu villa');
                if (! preg_match('/^[\p{L}\p{M}’\'-]+$/u', $author)) {
                    $author = __('Tamu villa');
                } elseif (count($parts) > 1 && preg_match('/^\p{L}/u', end($parts))) {
                    $author .= ' '.mb_substr(end($parts), 0, 1).'.';
                }

                return [
                    'author' => $author,
                    'rating' => $review->rating,
                    'comment' => $review->comment,
                    'month' => CarbonImmutable::parse($review->check_in)->locale(app()->getLocale())->translatedFormat('F Y'),
                ];
            });

        return view('landing-page', [
            'reviews' => $reviews,
            'reviewSummary' => $summary,
            'units' => $units,
            'destinations' => Destination::published()->limit(3)->get(),
            'monthLabel' => $month->locale(app()->getLocale())->translatedFormat('F Y'),
            'calendar' => $availability->calendar($month, $units, $reservations, false),
        ]);
    }
}
