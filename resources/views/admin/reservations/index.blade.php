<x-layouts.dashboard title="Kelola Reservasi">
    <div class="flex flex-col gap-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-villa-ink sm:text-[1.75rem]">Kelola Reservasi</h1>
                <p class="mt-1.5 text-sm text-villa-muted">Lihat riwayat dan jadwal menginap pelanggan.</p>
            </div>
            <a href="{{ route('admin.schedule') }}#reservasi-offline" class="villa-btn-primary">
                <x-icon name="plus" class="size-4" /> Catat reservasi offline
            </a>
        </header>

        <section aria-label="Daftar reservasi" class="overflow-hidden rounded-2xl border border-villa-line bg-villa-card">
            <form method="GET" action="{{ route('admin.reservations.index') }}" class="grid items-end gap-3 border-b border-villa-line p-4 sm:grid-cols-2 sm:p-6 xl:grid-cols-[minmax(0,1.5fr)_repeat(3,minmax(0,1fr))]">
                <div>
                    <label for="reservation-search" class="mb-1.5 block text-sm font-semibold">Nama tamu</label>
                    <input type="search" id="reservation-search" name="q" value="{{ $search }}" maxlength="100" placeholder="Cari nama tamu"
                        class="min-h-11 w-full rounded-lg border border-villa-line bg-villa-card px-3 text-sm text-villa-ink">
                </div>
                <div>
                    <label for="reservation-source" class="mb-1.5 block text-sm font-semibold">Sumber</label>
                    <select id="reservation-source" name="source" class="min-h-11 w-full rounded-lg border border-villa-line bg-villa-card px-3 text-sm text-villa-ink">
                        <option value="">Semua sumber</option>
                        <option value="offline" @selected($source === 'offline')>Offline</option>
                        <option value="online" @selected($source === 'online')>Online</option>
                    </select>
                </div>
                <div>
                    <label for="reservation-period" class="mb-1.5 block text-sm font-semibold">Tanggal check-out</label>
                    <select id="reservation-period" name="period" class="min-h-11 w-full rounded-lg border border-villa-line bg-villa-card px-3 text-sm text-villa-ink">
                        <option value="">Semua tanggal</option>
                        <option value="upcoming" @selected($period === 'upcoming')>Setelah hari ini</option>
                        <option value="past" @selected($period === 'past')>Hari ini atau sebelumnya</option>
                    </select>
                </div>
                <div>
                    <label for="reservation-status" class="mb-1.5 block text-sm font-semibold">Status</label>
                    <select id="reservation-status" name="status" class="min-h-11 w-full rounded-lg border border-villa-line bg-villa-card px-3 text-sm text-villa-ink">
                        <option value="">Semua status</option>
                        @foreach (\App\Enums\ReservationStatus::cases() as $reservationStatus)
                            <option value="{{ $reservationStatus->value }}" @selected($status === $reservationStatus->value)>{{ $reservationStatus->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex flex-wrap gap-2 sm:col-span-2 xl:col-span-4">
                    <button type="submit" class="villa-btn-primary"><x-icon name="search" class="size-4" /> Cari</button>
                    @if ($filters !== [])
                        <a href="{{ route('admin.reservations.index') }}" class="villa-btn-secondary">Reset</a>
                    @endif
                </div>
            </form>

            <div class="border-b border-villa-line px-4 py-3 text-sm text-villa-muted sm:px-6">
                {{ $reservations->total() }} reservasi {{ $filters === [] ? 'tercatat' : 'ditemukan' }}
            </div>

            <div class="grid divide-y divide-villa-line">
                @forelse ($reservations as $reservation)
                    <article class="grid gap-3 px-4 py-4 sm:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)_auto] sm:items-center sm:px-6">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-villa-muted">Reservasi #{{ $reservation->id }}</p>
                            <p class="mt-1 font-semibold wrap-anywhere text-villa-ink">{{ $reservation->guest_name }}</p>
                            <p class="mt-1 text-sm text-villa-muted">{{ $reservation->units->pluck('name')->join(', ') ?: 'Kamar belum tercatat' }}</p>
                        </div>
                        <div>
                            <p class="text-sm tabular-nums text-villa-ink">
                                {{ $reservation->check_in->format('d/m/Y') }} – {{ $reservation->check_out->format('d/m/Y') }}
                            </p>
                            <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                <span class="inline-flex rounded-md bg-villa-tint px-2.5 py-1 text-xs font-semibold text-villa-muted">{{ ucfirst($reservation->source) }}</span>
                                <x-reservation-status :status="$reservation->status" />
                                @if ($reservation->source === 'online')
                                    <x-payment-status :status="$reservation->payment?->status" />
                                @endif
                            </div>
                            @if ($reservation->total_amount !== null)
                                <p class="mt-1.5 text-sm font-semibold tabular-nums text-villa-ink">Rp {{ number_format($reservation->total_amount, 0, ',', '.') }}</p>
                            @endif
                        </div>
                        <a href="{{ route('admin.reservations.show', ['reservation' => $reservation] + $filters + ['page' => $reservations->currentPage() > 1 ? $reservations->currentPage() : null]) }}"
                            aria-label="Lihat detail reservasi {{ $reservation->id }}"
                            class="villa-btn-secondary justify-self-start sm:justify-self-end">
                            Detail <x-icon name="arrow-right" class="size-4" />
                        </a>
                    </article>
                @empty
                    <p class="px-4 py-8 text-sm text-villa-muted sm:px-6">
                        @if ($reservations->total() > 0)
                            Tidak ada reservasi pada halaman ini.
                        @elseif ($filters !== [])
                            Reservasi tidak ditemukan.
                        @else
                            Belum ada reservasi yang tercatat.
                        @endif
                    </p>
                @endforelse
            </div>

            @if ($reservations->hasPages())
                <nav aria-label="Halaman daftar reservasi" class="flex flex-wrap items-center justify-between gap-3 border-t border-villa-line px-4 py-4 text-sm text-villa-muted sm:px-6">
                    <p>
                        @if ($reservations->isNotEmpty())
                            Menampilkan {{ $reservations->firstItem() }}–{{ $reservations->lastItem() }} dari {{ $reservations->total() }} reservasi
                        @endif
                    </p>
                    <div class="flex flex-wrap gap-2">
                        @if ($reservations->currentPage() > $reservations->lastPage())
                            <a href="{{ $reservations->url(1) }}" class="villa-btn-secondary">Halaman pertama</a>
                        @elseif ($reservations->previousPageUrl())
                            <a href="{{ $reservations->previousPageUrl() }}" rel="prev" class="villa-btn-secondary">Sebelumnya</a>
                        @endif
                        @if ($reservations->nextPageUrl())
                            <a href="{{ $reservations->nextPageUrl() }}" rel="next" class="villa-btn-secondary">Berikutnya</a>
                        @endif
                    </div>
                </nav>
            @endif
        </section>
    </div>
</x-layouts.dashboard>
