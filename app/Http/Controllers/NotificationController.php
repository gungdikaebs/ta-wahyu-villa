<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('status') === 'unread' ? 'unread' : 'all';
        $user = $request->user();
        $notifications = ($filter === 'unread' ? $user->unreadNotifications() : $user->notifications())
            ->orderByDesc('id')
            ->paginate(15)
            ->appends(['status' => $filter]);

        $unreadCount = $user->unreadNotifications()->count();
        $request->attributes->set('notification_unread_count', $unreadCount);

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'filter' => $filter,
        ]);
    }

    public function read(Request $request, string $notification): RedirectResponse
    {
        $request->user()->notifications()->findOrFail($notification)->markAsRead();

        return redirect()->route('notifications.index')->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return redirect()->route('notifications.index')->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        $user = $request->user();
        $notification = $user->notifications()->findOrFail($notification);
        $notification->markAsRead();
        $data = $notification->data;
        $reservationId = filter_var($data['reservation_id'] ?? null, FILTER_VALIDATE_INT);
        $category = $data['category'] ?? null;

        if ($category === 'review' && ($user->isAdmin() || $user->isOwner())) {
            return redirect()->route($user->isAdmin() ? 'admin.reviews.index' : 'owner.reviews.index', ['reservation' => $reservationId]);
        }

        if ($user->isOwner()) {
            if ($category === 'payment') {
                return redirect()->route('owner.payments.index');
            }

            $checkIn = $data['check_in'] ?? null;
            $month = is_string($checkIn) && preg_match('/^\d{4}-(0[1-9]|1[0-2])-\d{2}$/D', $checkIn)
                ? substr($checkIn, 0, 7)
                : null;

            return redirect()->route('owner.schedule', $month ? ['month' => $month] : []);
        }

        if ($user->isAdmin()) {
            if ($reservationId && Reservation::query()->whereKey($reservationId)->exists()) {
                return redirect()->route('admin.reservations.show', $reservationId);
            }

            return redirect()->route($category === 'payment' ? 'admin.payments.index' : 'admin.reservations.index');
        }

        $reservation = $reservationId
            ? Reservation::query()->whereKey($reservationId)->where('created_by', $user->id)->where('source', 'online')->first()
            : null;

        return $reservation
            ? redirect()->route('reservations.show', $reservation)
            : redirect()->route('reservations.index');
    }
}
