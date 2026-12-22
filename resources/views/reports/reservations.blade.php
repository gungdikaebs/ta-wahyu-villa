<x-layouts.dashboard title="Laporan Reservasi">
    <div class="flex flex-col gap-6">
        <header>
            <h1 class="text-2xl font-bold tracking-tight text-villa-ink sm:text-[1.75rem]">Laporan reservasi</h1>
            <p class="mt-1.5 text-sm text-villa-muted">Pantau reservasi online dan offline berdasarkan tanggal check-in.</p>
            <a href="{{ route($isAdmin ? 'admin.reports.payments' : 'owner.reports.payments', $period) }}" class="villa-link mt-2 min-h-11 text-sm font-semibold text-villa-accent">
                Laporan pembayaran <x-icon name="arrow-right" class="villa-arrow size-4" />
            </a>
        </header>
        @include('reports.partials.period', ['reportRoute' => $isAdmin ? 'admin.reports.reservations' : 'owner.reports.reservations'])
        <section aria-label="Ringkasan reservasi" class="rounded-2xl border border-villa-line bg-villa-card p-4 sm:p-6">
            <h2 class="text-lg font-semibold text-villa-ink">Ringkasan reservasi</h2>
            <p class="mt-1 text-sm text-villa-muted">Reservasi dengan beberapa kamar dihitung satu kali.</p>
            <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                @foreach (['total' => 'Total reservasi', 'online' => 'Online', 'offline' => 'Offline', 'pending' => 'Menunggu konfirmasi', 'confirmed' => 'Dikonfirmasi', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan'] as $key => $label)
                    <div class="rounded-xl border border-villa-line p-4">
                        <dt class="text-sm font-medium text-villa-muted">{{ $label }}</dt>
                        <dd class="mt-2 text-2xl font-semibold tabular-nums text-villa-ink">{{ number_format($summary[$key], 0, ',', '.') }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
        <section class="overflow-hidden rounded-2xl border border-villa-line bg-villa-card">
            <div class="border-b border-villa-line px-4 py-5 sm:px-6">
                <h2 class="text-lg font-semibold text-villa-ink">Daftar reservasi</h2>
                <p class="mt-1 text-sm text-villa-muted">{{ $reservations->total() }} reservasi dalam periode</p>
            </div>
            <div class="divide-y divide-villa-line">
                @forelse ($reservations as $reservation)
                    <article class="grid gap-3 px-4 py-4 sm:grid-cols-2 sm:px-6 lg:grid-cols-[1fr_1fr_1fr]">
                        <div>
                            <p class="font-semibold text-villa-ink">Reservasi #{{ $reservation->id }}</p>
                            @if ($isAdmin)
                                <p class="mt-1 text-sm text-villa-muted">{{ $reservation->guest_name }}</p>
                            @endif
                            <p class="mt-1 text-sm text-villa-muted">{{ $reservation->units->pluck('name')->join(', ') ?: 'Kamar belum terhubung' }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-medium tabular-nums text-villa-ink">Check-in {{ $reservation->check_in->format('d/m/Y') }}</p>
                            <p class="mt-1 text-sm tabular-nums text-villa-muted">Check-out {{ $reservation->check_out->format('d/m/Y') }}</p>
                        </div>
                        <div class="flex flex-wrap items-start gap-2">
                            <span class="rounded-md bg-villa-tint px-2.5 py-1 text-xs font-semibold text-villa-muted">{{ ucfirst($reservation->source) }}</span>
                            <x-reservation-status :status="$reservation->status" />
                            @if ($isAdmin)
                                <a href="{{ route('admin.reservations.show', $reservation) }}" class="villa-link min-h-11 text-sm font-semibold text-villa-accent">Detail</a>
                            @endif
                        </div>
                    </article>
                @empty
                    <p class="px-4 py-8 text-sm text-villa-muted sm:px-6">Tidak ada reservasi dengan check-in pada periode ini.</p>
                @endforelse
            </div>
            @include('reports.partials.pagination', ['paginator' => $reservations])
        </section>
    </div>
</x-layouts.dashboard>
