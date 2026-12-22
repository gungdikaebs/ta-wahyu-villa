<x-layouts.dashboard title="Dashboard Pemilik">
    <div class="flex flex-col gap-8">
        <header class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="max-w-2xl">
                <p class="text-[13px] font-medium text-villa-muted">Panel pemilik · {{ auth()->user()->name }}</p>
                <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-villa-ink sm:text-[1.75rem]">Dashboard Pemilik</h1>
                <p class="mt-2 text-base leading-relaxed text-villa-muted">Pantau jadwal menginap dan laporan operasional Wahyu Villa Canggu.</p>
            </div>
            <a href="{{ route('owner.schedule') }}" class="villa-btn-primary w-full sm:w-auto sm:shrink-0">
                Lihat jadwal villa <x-icon name="arrow-right" class="villa-arrow size-4" />
            </a>
        </header>
        <section class="rounded-2xl border border-villa-line bg-villa-card p-4 sm:p-6">
            <h2 class="text-lg font-semibold text-villa-ink">Ringkasan bulan berjalan</h2>
            <p class="mt-1 text-sm text-villa-muted">{{ \Carbon\CarbonImmutable::parse($period['start_date'])->format('d/m/Y') }} – {{ \Carbon\CarbonImmutable::parse($period['end_date'])->format('d/m/Y') }} · WITA</p>
            <div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-xl border border-villa-line p-4">
                    <p class="text-sm font-medium text-villa-muted">Reservasi check-in</p>
                    <p class="mt-2 text-2xl font-semibold tabular-nums text-villa-ink">{{ number_format($reservationSummary['total'], 0, ',', '.') }}</p>
                    <p class="mt-2 text-sm text-villa-muted">{{ $reservationSummary['online'] }} online · {{ $reservationSummary['offline'] }} offline</p>
                </div>
                <div class="rounded-xl border border-villa-line p-4">
                    <p class="text-sm font-medium text-villa-muted">Menunggu konfirmasi</p>
                    <p class="mt-2 text-2xl font-semibold tabular-nums text-villa-ink">{{ number_format($reservationSummary['pending'], 0, ',', '.') }}</p>
                    <p class="mt-2 text-sm text-villa-muted">{{ $reservationSummary['confirmed'] }} dikonfirmasi · {{ $reservationSummary['rejected'] }} ditolak · {{ $reservationSummary['cancelled'] }} dibatalkan</p>
                </div>
                <div class="rounded-xl border border-villa-line p-4">
                    <p class="text-sm font-medium text-villa-muted">Penerimaan terverifikasi</p>
                    <p class="mt-2 break-words text-xl font-semibold tabular-nums text-villa-ink">Rp {{ number_format($paymentSummary['received_total'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl border border-villa-line p-4">
                    <p class="text-sm font-medium text-villa-muted">Refund terkonfirmasi</p>
                    <p class="mt-2 break-words text-xl font-semibold tabular-nums text-villa-ink">Rp {{ number_format($paymentSummary['refunded_total'], 0, ',', '.') }}</p>
                </div>
            </div>
            <p class="mt-3 text-sm text-villa-muted">Nominal pembayaran berasal dari transaksi Midtrans Sandbox.</p>
        </section>
        <section aria-label="Akses laporan dan jadwal" class="grid gap-4 sm:grid-cols-2 lg:gap-6">
            @foreach ([
                ['Laporan reservasi', 'Lihat reservasi online dan offline per tanggal check-in.', 'owner.reports.reservations'],
                ['Laporan pembayaran', 'Lihat penerimaan dan refund menurut tanggal kejadian.', 'owner.reports.payments'],
                ['Pemantauan pembayaran', 'Periksa status transaksi pembayaran.', 'owner.payments.index'],
                ['Jadwal villa', 'Periksa tanggal tersedia dan terisi per kamar.', 'owner.schedule'],
            ] as [$label, $description, $destination])
                <a href="{{ route($destination) }}" class="villa-card-link group rounded-2xl border border-villa-line bg-villa-card p-6">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-lg font-semibold text-villa-ink">{{ $label }}</h2>
                        <x-icon name="arrow-right" class="villa-arrow size-4 text-villa-muted group-hover:text-villa-accent" />
                    </div>
                    <p class="mt-2 text-sm leading-relaxed text-villa-muted">{{ $description }}</p>
                </a>
            @endforeach
        </section>
    </div>
</x-layouts.dashboard>
