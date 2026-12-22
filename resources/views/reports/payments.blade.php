<x-layouts.dashboard title="Laporan Pembayaran">
    <div class="flex flex-col gap-6">
        <header>
            <h1 class="text-2xl font-bold tracking-tight text-villa-ink sm:text-[1.75rem]">Laporan pembayaran</h1>
            <p class="mt-1.5 text-sm text-villa-muted">Penerimaan dan refund terkonfirmasi dari Midtrans Sandbox.</p>
            <a href="{{ route($isAdmin ? 'admin.reports.reservations' : 'owner.reports.reservations', $period) }}" class="villa-link mt-2 min-h-11 text-sm font-semibold text-villa-accent">
                Laporan reservasi <x-icon name="arrow-right" class="villa-arrow size-4" />
            </a>
        </header>
        @include('reports.partials.period', ['reportRoute' => $isAdmin ? 'admin.reports.payments' : 'owner.reports.payments'])
        <section class="rounded-2xl border border-villa-line bg-villa-card p-4 sm:p-6">
            <h2 class="text-lg font-semibold text-villa-ink">Arus pembayaran dalam periode</h2>
            <p class="mt-1 text-sm text-villa-muted">Penerimaan dan refund mengikuti tanggal kejadian masing-masing. Nominal offline tidak tercatat dan biaya Midtrans tidak diperhitungkan.</p>
            <dl class="mt-4 grid gap-3 sm:grid-cols-3">
                @foreach (['received_total' => 'Penerimaan terverifikasi', 'refunded_total' => 'Refund terkonfirmasi', 'net_total' => 'Selisih penerimaan dan refund'] as $key => $label)
                    <div class="rounded-xl border border-villa-line p-4">
                        <dt class="text-sm font-medium text-villa-muted">{{ $label }}</dt>
                        <dd class="mt-2 break-words text-xl font-semibold tabular-nums text-villa-ink">Rp {{ number_format($summary[$key], 0, ',', '.') }}</dd>
                        @if ($key === 'received_total')
                            <p class="mt-1 text-sm text-villa-muted">{{ $summary['received_count'] }} penerimaan</p>
                        @elseif ($key === 'refunded_total')
                            <p class="mt-1 text-sm text-villa-muted">{{ $summary['refunded_count'] }} refund</p>
                        @endif
                    </div>
                @endforeach
            </dl>
        </section>
        <section class="rounded-2xl border border-villa-line bg-villa-card p-4 sm:p-6">
            <h2 class="text-lg font-semibold text-villa-ink">Pemantauan status saat ini</h2>
            <p class="mt-1 text-sm text-villa-muted">Status transaksi saat ini untuk semua periode. Status ini tidak menentukan tanggal arus dana.</p>
            <dl class="mt-4 grid gap-3 sm:grid-cols-2">
                <div class="rounded-xl border border-villa-line p-4">
                    <dt class="text-sm font-medium text-villa-muted">Menunggu refund</dt>
                    <dd class="mt-2 font-semibold text-villa-ink">{{ $summary['refund_pending_count'] }} transaksi · Rp {{ number_format($summary['refund_pending_total'], 0, ',', '.') }}</dd>
                    <a href="{{ route($isAdmin ? 'admin.payments.index' : 'owner.payments.index', ['status' => 'refund_pending']) }}" class="villa-link mt-2 min-h-11 text-sm font-semibold text-villa-accent">Lihat transaksi</a>
                </div>
                <div class="rounded-xl border border-villa-line p-4">
                    <dt class="text-sm font-medium text-villa-muted">Perlu pemeriksaan</dt>
                    <dd class="mt-2 font-semibold text-villa-ink">{{ $summary['review_count'] }} transaksi</dd>
                    <a href="{{ route($isAdmin ? 'admin.payments.index' : 'owner.payments.index', ['status' => 'review']) }}" class="villa-link mt-2 min-h-11 text-sm font-semibold text-villa-accent">Lihat transaksi</a>
                </div>
            </dl>
        </section>
        <section class="overflow-hidden rounded-2xl border border-villa-line bg-villa-card">
            <div class="border-b border-villa-line px-4 py-5 sm:px-6">
                <h2 class="text-lg font-semibold text-villa-ink">Kejadian pembayaran</h2>
                <p class="mt-1 text-sm text-villa-muted">Penerimaan dan refund yang tercatat dalam periode pilihan.</p>
            </div>
            <div class="divide-y divide-villa-line">
                @forelse ($payments as $payment)
                    <article class="grid gap-3 px-4 py-4 sm:grid-cols-2 sm:px-6">
                        <div>
                            <p class="font-semibold text-villa-ink">Reservasi #{{ $payment->reservation_id }}</p>
                            @if ($payment->payment_type)
                                <p class="mt-1 text-sm text-villa-muted">{{ strtoupper(str_replace('_', ' ', $payment->payment_type)) }}</p>
                            @endif
                            <div class="mt-2"><x-payment-status :status="$payment->status" /></div>
                        </div>
                        <div class="space-y-2 text-sm text-villa-ink">
                            @if ($payment->received_in_period)
                                <p>Penerimaan · {{ $payment->paid_at->setTimezone(config('app.villa_timezone'))->format('d/m/Y') }}<br>
                                    <span class="font-semibold tabular-nums">Rp {{ number_format($payment->amount, 0, ',', '.') }}</span>
                                </p>
                            @endif
                            @if ($payment->refunded_in_period)
                                <p>Refund · {{ $payment->refunded_at->setTimezone(config('app.villa_timezone'))->format('d/m/Y') }}<br>
                                    <span class="font-semibold tabular-nums">Rp {{ number_format($payment->amount, 0, ',', '.') }}</span>
                                </p>
                            @endif
                        </div>
                    </article>
                @empty
                    <p class="px-4 py-8 text-sm text-villa-muted sm:px-6">Tidak ada penerimaan atau refund terkonfirmasi dalam periode ini.</p>
                @endforelse
            </div>
            @include('reports.partials.pagination', ['paginator' => $payments])
        </section>
    </div>
</x-layouts.dashboard>
