<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Reservation;
use App\Services\MidtransException;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $rawStatus = $request->query('status');
        $status = is_string($rawStatus) ? PaymentStatus::tryFrom($rawStatus)?->value ?? '' : '';

        $totals = Payment::query()
            ->selectRaw('status, COALESCE(SUM(amount), 0) as total')
            ->whereIn('status', [
                PaymentStatus::Paid->value,
                PaymentStatus::RefundPending->value,
                PaymentStatus::Refunded->value,
            ])
            ->groupBy('status')
            ->pluck('total', 'status');

        $payments = Payment::query()
            ->with('reservation:id,check_in,check_out')
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->orderByDesc('id')
            ->paginate(15)
            ->appends($status !== '' ? ['status' => $status] : []);

        return view('payments.index', [
            'isAdmin' => $request->user()->isAdmin(),
            'status' => $status,
            'summary' => [
                'paid' => (int) ($totals[PaymentStatus::Paid->value] ?? 0),
                'refund_pending' => (int) ($totals[PaymentStatus::RefundPending->value] ?? 0),
                'refunded' => (int) ($totals[PaymentStatus::Refunded->value] ?? 0),
            ],
            'payments' => $payments,
        ]);
    }

    public function checkout(Request $request, Reservation $reservation, PaymentService $payments): RedirectResponse
    {
        abort_unless($reservation->belongsToCustomer($request->user()), 404);

        try {
            $redirectUrl = $payments->checkout($reservation, $request->user());
        } catch (MidtransException $exception) {
            throw ValidationException::withMessages(['payment' => $exception->getMessage()]);
        }

        return redirect()->away($redirectUrl);
    }

    public function refresh(Request $request, Reservation $reservation, PaymentService $payments): RedirectResponse
    {
        abort_unless($reservation->belongsToCustomer($request->user()), 404);

        $payment = $reservation->payment;

        if ($payment === null) {
            throw ValidationException::withMessages(['payment' => 'Tagihan pembayaran belum tersedia untuk reservasi ini.']);
        }

        try {
            $payments->refresh($payment);
        } catch (MidtransException $exception) {
            throw ValidationException::withMessages(['payment' => $exception->getMessage()]);
        }

        return redirect()->route('reservations.show', $reservation)
            ->with('status', 'Status pembayaran telah diperbarui.');
    }

    public function adminRefresh(Payment $payment, PaymentService $payments): RedirectResponse
    {
        try {
            $payments->refresh($payment);
        } catch (MidtransException $exception) {
            throw ValidationException::withMessages(['payment' => $exception->getMessage()]);
        }

        return redirect()->route('admin.reservations.show', $payment->reservation_id)
            ->with('status', 'Status pembayaran telah diperbarui.');
    }

    public function refund(Request $request, Payment $payment, PaymentService $payments): RedirectResponse
    {
        try {
            $payments->refund($payment, $request->user());
        } catch (MidtransException $exception) {
            throw ValidationException::withMessages(['payment' => $exception->getMessage()]);
        }

        return redirect()->route('admin.reservations.show', $payment->reservation_id)
            ->with('status', 'Permintaan refund telah diperiksa. Perbarui status untuk melihat konfirmasi dari Midtrans.');
    }

    public function manualRefund(Request $request, Payment $payment, PaymentService $payments): RedirectResponse
    {
        $validated = $request->validate([
            'refund_reference' => ['required', 'string', 'max:255'],
        ], [
            'refund_reference.required' => 'Masukkan nomor referensi atau bukti pengembalian dana.',
            'refund_reference.max' => 'Referensi pengembalian dana maksimal 255 karakter.',
        ]);

        try {
            $payments->recordManualRefund($payment, $request->user(), trim($validated['refund_reference']));
        } catch (MidtransException $exception) {
            throw ValidationException::withMessages(['payment' => $exception->getMessage()]);
        }

        return redirect()->route('admin.reservations.show', $payment->reservation_id)
            ->with('status', 'Pengembalian dana manual berhasil dicatat.');
    }
}
