<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Http\Requests\StoreStayReviewRequest;
use App\Models\Reservation;
use App\Models\StayReview;
use App\Services\ReservationNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StayReviewController extends Controller
{
    public function __construct(private ReservationNotificationService $notifications) {}

    public function store(StoreStayReviewRequest $request, Reservation $reservation): RedirectResponse
    {
        DB::transaction(function () use ($request, $reservation): void {
            $public = $request->filled('rating') || $request->boolean('publish_existing');
            $stay = Reservation::openForFeedback()->where('created_by', $request->user()->id)->lockForUpdate()->find($reservation->id);
            abort_unless($stay && $stay->payment()->lockForUpdate()->first()?->status === PaymentStatus::Paid, 403);

            $review = $stay->stayReview()->lockForUpdate()->first() ?? new StayReview;
            $review->reservation_id = $stay->id;

            if ($request->filled('private_feedback')) {
                abort_if($review->private_feedback !== null, 409);
                $review->private_feedback = $request->validated('private_feedback');
            }

            if ($public) {
                if ($review->rating !== null) {
                    abort_unless($review->isUnpublishedLegacy() && $request->boolean('publish_existing'), 409);
                } else {
                    abort_if($request->boolean('publish_existing'), 409);
                    $review->rating = $request->validated('rating');
                    $review->comment = $request->validated('comment');
                }

                $review->status = 'published';
                $review->published_at = now();
            } elseif (! $review->exists) {
                $review->status = 'private';
            }

            $review->save();
            $event = $public ? 'review.published' : 'review.feedback';
            $this->notifications->send($stay, $event, [UserRole::Admin, UserRole::Owner]);
        });

        return to_route('reservations.show', $reservation)->with('status', ($request->filled('rating') || $request->boolean('publish_existing'))
            ? 'Ulasan Anda telah diterbitkan.'
            : 'Terima kasih atas masukan Anda.');
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:published,private'],
            'reservation' => ['nullable', 'integer', 'min:1'],
        ]);

        return view('reviews.index', [
            'reviews' => StayReview::query()->with('reservation.units:id,name')
                ->when(($filters['status'] ?? null) === 'published', fn ($query) => $query->whereIn('status', StayReview::PUBLIC_STATUSES))
                ->when(($filters['status'] ?? null) === 'private', fn ($query) => $query->where('status', 'private'))
                ->when($filters['reservation'] ?? null, fn ($query, $id) => $query->where('reservation_id', $id))
                ->latest('updated_at')->orderByDesc('id')->paginate(10)->withQueryString(),
        ]);
    }
}
