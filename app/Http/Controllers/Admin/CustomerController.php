<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $query = $request->query('q');
        $search = is_string($query) ? mb_substr(trim($query), 0, 100) : '';
        $customers = User::query()->where('role', UserRole::User->value);

        if ($search !== '') {
            $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

            $customers->where(function (Builder $query) use ($pattern): void {
                $query->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("email LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("phone LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        return view('admin.customers.index', [
            'customers' => $customers
                ->withCount(['reservations' => fn (Builder $query) => $query->where('source', 'online')])
                ->latest()
                ->orderByDesc('id')
                ->paginate(15, ['id', 'name', 'email', 'phone', 'photo_path', 'created_at'])
                ->appends($search === '' ? [] : ['q' => $search]),
            'search' => $search,
        ]);
    }

    public function show(Request $request, User $customer): View
    {
        abort_unless($customer->isUser(), 404);

        $reservations = Reservation::query()
            ->where('source', 'online')
            ->where('created_by', $customer->getKey())
            ->with(['units:id,name', 'payment:id,reservation_id,status,amount'])
            ->orderByDesc('check_in')
            ->orderByDesc('id')
            ->get();

        $totalPaid = $reservations
            ->filter(fn (Reservation $reservation): bool => $reservation->payment?->status === PaymentStatus::Paid)
            ->sum(fn (Reservation $reservation): int => (int) ($reservation->payment?->amount ?? 0));

        return view('admin.customers.show', [
            'customer' => $customer,
            'reservations' => $reservations,
            'stats' => [
                'total' => $reservations->count(),
                'confirmed' => $reservations->where('status', ReservationStatus::Confirmed)->count(),
                'total_paid' => $totalPaid,
            ],
            'listUrl' => route('admin.customers.index', $request->only(['q', 'page'])),
        ]);
    }
}
