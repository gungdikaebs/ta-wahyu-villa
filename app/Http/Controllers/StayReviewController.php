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
            $public = $request->filled('rating');
            $eligible = $public ? Reservation::reviewableToday() : Reservation::openForFeedback();
            $stay = $eligible->where('created_by', $request->user()->id)->lockForUpdate()->find($reservation->id);
            abort_unless($stay && $stay->payment()->lockForUpdate()->first()?->status === PaymentStatus::Paid, 403);

            $review = $stay->stayReview()->lockForUpdate()->first() ?? new StayReview;
            $review->reservation_id = $stay->id;

            if ($request->filled('private_feedback')) {
                abort_if($review->private_feedback !== null, 409);
                $review->private_feedback = $request->validated('private_feedback');
            }

            if ($public) {
                if ($review->exists && $review->status !== 'private') {
                    abort_unless($review->status === 'rejected' && $review->revision === $request->integer('revision'), 409);
                    $review->revision++;
                }

                if (! $review->exists) {
                    $review->revision = 1;
                }

                $review->rating = $request->validated('rating');
                $review->comment = $request->validated('comment');
                $review->status = 'pending';
                $review->reason = null;
                $review->moderated_by = null;
                $review->moderated_at = null;
            } elseif (! $review->exists) {
                $review->status = 'private';
            }

            $review->save();
            $event = $public ? 'review.submitted:'.$review->revision : 'review.feedback';
            $this->notifications->send($stay, $event, [UserRole::Admin, UserRole::Owner]);
        });

        return to_route('reservations.show', $reservation)->with('status', $request->filled('rating')
            ? 'Ulasan Anda sedang menunggu moderasi.'
            : 'Terima kasih atas masukan Anda.');
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:pending,approved,rejected,private'],
            'reservation' => ['nullable', 'integer', 'min:1'],
        ]);

        return view('reviews.index', [
            'reviews' => StayReview::query()->with('reservation.units:id,name')
                ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
                ->when($filters['reservation'] ?? null, fn ($query, $id) => $query->where('reservation_id', $id))
                ->latest('updated_at')->orderByDesc('id')->paginate(10)->withQueryString(),
        ]);
    }

    public function moderate(Request $request, StayReview $review): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'reason' => ['required_if:decision,rejected', 'nullable', 'string', 'max:500'],
            'revision' => ['required', 'integer', 'min:1'],
        ], [
            'reason.required_if' => 'Tuliskan alasan penolakan agar tamu dapat memperbaiki ulasannya.',
            'reason.max' => 'Alasan penolakan maksimal 500 karakter.',
        ]);

        DB::transaction(function () use ($request, $review, $data): void {
            $current = StayReview::query()->lockForUpdate()->findOrFail($review->id);
            abort_unless($current->status === 'pending' && $current->revision === (int) $data['revision'], 409);
            $current->status = $data['decision'];
            $current->reason = $data['decision'] === 'rejected' ? $data['reason'] : null;
            $current->moderated_by = $request->user()->id;
            $current->moderated_at = now();
            $current->save();
            $this->notifications->send($current->reservation, 'review.'.$current->status.':'.$current->revision, [UserRole::User]);
        });

        return back()->with('status', 'Keputusan ulasan disimpan.');
    }
}
