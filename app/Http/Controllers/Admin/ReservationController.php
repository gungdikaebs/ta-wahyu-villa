<?php

namespace App\Http\Controllers\Admin;

use App\Actions\UpdateOnlineReservationStatus;
use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateReservationStatusRequest;
use App\Models\Reservation;
use App\Models\VillaUnit;
use App\Services\MidtransException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function index(Request $request): View
    {
        $query = $request->query('q');
        $search = is_string($query) ? mb_substr(trim($query), 0, 100) : '';
        $source = $request->query('source');
        $source = in_array($source, ['offline', 'online'], true) ? $source : '';
        $period = $request->query('period');
        $period = in_array($period, ['upcoming', 'past'], true) ? $period : '';
        $status = $request->query('status');
        $status = is_string($status) ? ReservationStatus::tryFrom($status)?->value ?? '' : '';
        $today = today(config('app.villa_timezone'))->toDateString();

        $reservations = Reservation::query()->with(['units:id,name', 'payment:id,reservation_id,status']);

        if ($search !== '') {
            $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $reservations->whereRaw("guest_name LIKE ? ESCAPE '!'", [$pattern]);
        }

        if ($source !== '') {
            $reservations->where('source', $source);
        }

        if ($period !== '') {
            $reservations->where('check_out', $period === 'upcoming' ? '>' : '<=', $today);
        }

        if ($status !== '') {
            $reservations->where('status', $status);
        }

        $filters = array_filter([
            'q' => $search,
            'source' => $source,
            'period' => $period,
            'status' => $status,
        ], fn (string $value): bool => $value !== '');

        $summary = Reservation::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending', [ReservationStatus::Pending->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as confirmed', [ReservationStatus::Confirmed->value])
            ->first();

        return view('admin.reservations.index', [
            'reservations' => $reservations->orderByDesc('check_in')->orderByDesc('id')
                ->paginate(15)
                ->appends($filters),
            'stats' => [
                'total' => (int) ($summary?->total ?? 0),
                'pending' => (int) ($summary?->pending ?? 0),
                'confirmed' => (int) ($summary?->confirmed ?? 0),
            ],
            'search' => $search,
            'source' => $source,
            'period' => $period,
            'status' => $status,
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, Reservation $reservation): View
    {
        $relations = ['units:id,name', 'payment'];

        if ($reservation->source === 'online') {
            $relations[] = 'customer:id,name,phone';
        }

        $reservation->load($relations);

        return view('admin.reservations.show', [
            'units' => $reservation->source === 'offline' ? VillaUnit::query()->orderBy('number')->get(['id', 'name']) : collect(),
            'reservation' => $reservation,
            'listUrl' => route('admin.reservations.index', $request->only(['q', 'source', 'period', 'status', 'page'])),
        ]);
    }

    public function updateStatus(UpdateReservationStatusRequest $request, Reservation $reservation, UpdateOnlineReservationStatus $update): RedirectResponse
    {
        $status = ReservationStatus::from($request->validated('status'));

        try {
            $update->handle($reservation, $status);
        } catch (MidtransException) {
            throw ValidationException::withMessages(['status' => 'Pembatalan belum dapat diverifikasi oleh Midtrans. Silakan coba lagi.']);
        }

        return redirect()->route('admin.reservations.show', $reservation)
            ->with('status', 'Status reservasi berhasil diperbarui menjadi '.$status->label().'.');
    }
}
