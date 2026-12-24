@props(['reservation', 'admin' => false])

@php
    $payment = $reservation->payment;
    $amount = $payment?->amount ?? $reservation->total_amount;
    $timezone = config('app.villa_timezone');
@endphp

<section aria-labelledby="payment-heading" class="max-w-3xl rounded-2xl border border-villa-line bg-villa-card">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-villa-line px-4 py-4 sm:px-6">
        <h2 id="payment-heading" class="text-lg font-semibold text-villa-ink">{{ __('Pembayaran') }}</h2>
        @if ($reservation->source === 'online')
            <x-payment-status :status="$payment?->status" />
        @else
            <span class="rounded-md bg-villa-tint px-2.5 py-1 text-xs font-semibold text-villa-muted">Offline</span>
        @endif
    </div>

    @if ($reservation->source !== 'online')
        <p class="p-4 text-sm text-villa-muted sm:p-6">{{ __('Pembayaran reservasi offline dicatat di luar Midtrans.') }}</p>
    @else
        <div class="p-4 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-medium text-villa-muted">{{ __('Total tagihan') }}</p>
                    @if ($amount !== null)
                        <p class="mt-1 text-3xl font-bold tracking-tight tabular-nums text-villa-ink">Rp {{ number_format($amount, 0, ',', '.') }}</p>
                    @else
                        <p class="mt-1 font-semibold text-villa-ink">{{ __('Belum tersedia') }}</p>
                    @endif
                </div>
                <p class="rounded-md bg-villa-tint px-3 py-2 text-xs font-semibold text-villa-accent">Midtrans Sandbox</p>
            </div>

            @if ($payment)
                <dl class="mt-5 grid gap-x-6 gap-y-4 border-t border-villa-line pt-4 text-sm sm:grid-cols-2">
                    <div class="min-w-0">
                        <dt class="font-medium text-villa-muted">{{ __('ID transaksi') }}</dt>
                        <dd class="mt-1 wrap-anywhere font-medium text-villa-ink">{{ $payment->order_id }}</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-villa-muted">{{ __('Metode pembayaran') }}</dt>
                        <dd class="mt-1 text-villa-ink">{{ $payment->payment_type ? strtoupper(str_replace('_', ' ', $payment->payment_type)) : 'Belum dipilih' }}</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-villa-muted">{{ __('Batas pembayaran (WITA)') }}</dt>
                        <dd class="mt-1 font-medium text-villa-ink">
                            <time datetime="{{ $payment->expires_at->toIso8601String() }}">{{ $payment->expires_at->setTimezone($timezone)->locale(app()->getLocale())->translatedFormat('d F Y, H:i') }}</time>
                        </dd>
                    </div>
                    @if ($payment->paid_at)
                        <div>
                            <dt class="font-medium text-villa-muted">{{ __('Waktu bayar / verifikasi (WITA)') }}</dt>
                            <dd class="mt-1 text-villa-ink">{{ $payment->paid_at->setTimezone($timezone)->locale(app()->getLocale())->translatedFormat('d F Y, H:i') }}</dd>
                        </div>
                    @endif
                    @if ($payment->refunded_at)
                        <div>
                            <dt class="font-medium text-villa-muted">{{ __('Waktu refund (WITA)') }}</dt>
                            <dd class="mt-1 text-villa-ink">{{ $payment->refunded_at->setTimezone($timezone)->locale(app()->getLocale())->translatedFormat('d F Y, H:i') }}</dd>
                        </div>
                        <div>
                            <dt class="font-medium text-villa-muted">{{ __('Metode refund') }}</dt>
                            <dd class="mt-1 text-villa-ink">{{ ucfirst($payment->refund_method ?? 'Midtrans') }}</dd>
                        </div>
                        @if ($admin && $payment->refund_reference)
                            <div class="min-w-0 sm:col-span-2">
                                <dt class="font-medium text-villa-muted">{{ __('Referensi refund') }}</dt>
                                <dd class="mt-1 wrap-anywhere text-villa-ink">{{ $payment->refund_reference }}</dd>
                            </div>
                        @endif
                    @endif
                </dl>

                <div class="mt-5 border-t border-villa-line pt-4">
                    <p class="text-sm leading-relaxed text-villa-muted">
                        @switch($payment->status->value)
                            @case('unpaid')
                            @case('pending')
                                {{ __('Selesaikan pembayaran sebelum batas waktu agar kamar tetap dialokasikan. Gunakan simulator Midtrans Sandbox.') }}
                                @break
                            @case('failed')
                                {{ __('Pembayaran belum berhasil. Anda dapat mencoba kembali selama waktu pembayaran belum berakhir.') }}
                                @break
                            @case('paid')
                                {{ __('Pembayaran lunas telah terverifikasi oleh sistem.') }}
                                @break
                            @case('expired')
                                {{ __('Batas pembayaran telah berakhir.') }}
                                @break
                            @case('cancelled')
                                {{ __('Transaksi pembayaran telah dibatalkan.') }}
                                @break
                            @case('refund_pending')
                                {{ __('Pengembalian penuh sebesar Rp') }} {{ number_format($payment->amount, 0, ',', '.') }} {{ __('sedang menunggu penanganan admin.') }}
                                @break
                            @case('refunded')
                                {{ __('Pengembalian dana penuh telah tercatat.') }}
                                @break
                            @case('review')
                                {{ __('Status transaksi perlu diperiksa kembali. Hubungi admin untuk bantuan.') }}
                                @break
                        @endswitch
                    </p>

                    <div class="mt-4 flex flex-wrap gap-2">
                        @if (!$admin && $payment->canCheckout())
                            <form method="POST" action="{{ route('reservations.payments.checkout', $reservation) }}">
                                @csrf
                                <button type="submit" class="villa-btn-primary">
                                    {{ $payment->status->value === 'failed' ? __('Coba bayar lagi') : __('Bayar sekarang') }}
                                    <x-icon name="arrow-right" class="size-4" />
                                </button>
                            </form>
                        @endif
                        @if ($payment->status->value !== 'refunded' && ($payment->snap_token !== null || $payment->transaction_id !== null || $payment->status->canPay() || $payment->status->value === 'refund_pending'))
                            <form method="POST" action="{{ $admin ? route('admin.payments.refresh', $payment) : route('reservations.payments.refresh', $reservation) }}">
                                @csrf
                                <button type="submit" class="villa-btn-secondary">{{ __('Perbarui status pembayaran') }}</button>
                            </form>
                        @endif
                    </div>
                </div>

                @if ($admin && $payment->status->value === 'refund_pending' && $reservation->status->value === 'cancelled')
                    <section aria-labelledby="refund-heading" class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4">
                        <h3 id="refund-heading" class="font-semibold text-amber-900">Proses pengembalian penuh</h3>
                        <p class="mt-1 text-sm leading-relaxed text-amber-900">Nominal pengembalian Rp {{ number_format($payment->amount, 0, ',', '.') }}.</p>
                        @if ($payment->transaction_id === null || $payment->paid_at === null)
                            <p class="mt-3 text-sm text-amber-900">Verifikasi transaksi ke Midtrans sebelum memproses pengembalian dana.</p>
                        @elseif ($payment->refundSubmitted())
                            <p class="mt-3 text-sm text-amber-900">Permintaan telah diproses. Menunggu konfirmasi pengembalian dari penyedia pembayaran.</p>
                        @elseif ($payment->canRefundViaMidtrans())
                            <details class="mt-3">
                                <summary class="villa-btn-secondary w-fit list-none [&::-webkit-details-marker]:hidden">Proses refund melalui Midtrans</summary>
                                <form method="POST" action="{{ route('admin.payments.refund', $payment) }}" class="mt-3 border-t border-amber-200 pt-3">
                                    @csrf
                                    <p class="text-sm text-amber-900">Konfirmasi pengembalian dana penuh untuk transaksi ini.</p>
                                    <button type="submit" class="villa-btn-primary mt-3">Konfirmasi refund</button>
                                </form>
                            </details>
                        @else
                            <p class="mt-2 text-sm leading-relaxed text-amber-900">Metode ini memerlukan pengembalian di luar Midtrans. Catat referensi setelah dana benar-benar dikembalikan.</p>
                            <details class="mt-3">
                                <summary class="villa-btn-secondary w-fit list-none [&::-webkit-details-marker]:hidden">Catat refund manual</summary>
                                <form method="POST" action="{{ route('admin.payments.refund.manual', $payment) }}" class="mt-3 border-t border-amber-200 pt-3">
                                    @csrf
                                    <label for="refund-reference" class="mb-1.5 block text-sm font-semibold text-villa-ink">Referensi pengembalian dana</label>
                                    <input id="refund-reference" name="refund_reference" required maxlength="255" value="{{ old('refund_reference') }}" placeholder="Nomor referensi transfer atau bukti"
                                        class="min-h-11 w-full rounded-lg border border-villa-line bg-villa-card px-3 text-sm text-villa-ink">
                                    <button type="submit" class="villa-btn-primary mt-3">Konfirmasi dana dikembalikan</button>
                                </form>
                            </details>
                        @endif
                    </section>
                @endif
            @elseif ($reservation->status->value === 'pending')
                <p class="mt-4 text-sm leading-relaxed text-villa-muted">{{ __('Tagihan diterbitkan ketika admin menyetujui reservasi. Batas pembayaran 2 jam dimulai saat persetujuan.') }}</p>
            @elseif ($reservation->status->value === 'confirmed')
                <p class="mt-4 text-sm leading-relaxed text-villa-muted">{{ __('Rincian pembayaran belum tersedia untuk reservasi ini. Hubungi admin villa untuk bantuan.') }}</p>
            @else
                <p class="mt-4 text-sm text-villa-muted">{{ __('Tidak ada pembayaran Midtrans untuk reservasi ini.') }}</p>
            @endif
        </div>
    @endif
</section>
