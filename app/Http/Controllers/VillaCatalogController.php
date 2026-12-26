<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\StayReview;
use App\Models\VillaUnit;
use App\Services\VillaAvailability;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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
            ->orderByDesc('stay_reviews.published_at')->orderByDesc('stay_reviews.id')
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

    public function show(Request $request, VillaUnit $villaUnit, VillaAvailability $availability): View
    {
        $today = today(config('app.villa_timezone'));
        $currentMonthKey = $today->format('Y-m');
        $requestedMonth = $request->query('month');
        $monthKey = is_string($requestedMonth) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $requestedMonth) && $requestedMonth >= $currentMonthKey
            ? $requestedMonth
            : $currentMonthKey;

        $month = Carbon::parse($monthKey.'-01', $today->timezone)->locale(app()->getLocale());
        $secondMonth = $month->copy()->addMonth();
        $rangeEnd = $month->copy()->addMonths(2);
        $reservations = $availability->reservations($month->toDateString(), $rangeEnd->toDateString(), false, null, null);
        $unitCollection = new Collection([$villaUnit]);

        $calendars = [
            [
                'label' => $month->translatedFormat('F Y'),
                'days' => $availability->calendar($month, $unitCollection, $reservations, false)[$villaUnit->id],
            ],
            [
                'label' => $secondMonth->translatedFormat('F Y'),
                'days' => $availability->calendar($secondMonth, $unitCollection, $reservations, false)[$villaUnit->id],
            ],
        ];

        $facilitiesList = collect(preg_split('/\r\n|\r|\n/', (string) $villaUnit->facilities))
            ->map(fn (string $line): string => trim(ltrim(trim($line), "-•* \t")))
            ->filter()
            ->values()
            ->all();

        return view('villas.show', [
            'unit' => $villaUnit,
            'facilitiesList' => $facilitiesList,
            'calendars' => $calendars,
            'monthLabel' => $month->translatedFormat('F Y').' – '.$secondMonth->translatedFormat('F Y'),
            'previousMonth' => $monthKey > $currentMonthKey ? $month->copy()->subMonth()->format('Y-m') : null,
            'nextMonth' => $secondMonth->format('Y-m') < '9999-01' ? $secondMonth->format('Y-m') : null,
            'otherUnits' => VillaUnit::query()
                ->whereKeyNot($villaUnit->getKey())
                ->orderBy('number')
                ->get(['id', 'number', 'name', 'capacity', 'nightly_rate']),
        ]);
    }
}
