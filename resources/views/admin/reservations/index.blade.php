<x-layouts.dashboard title="Kelola Reservasi">
    <div class="flex flex-col gap-6 sm:gap-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-[13px] font-medium text-villa-muted">Panel admin</p>
                <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-villa-ink sm:text-[1.75rem]">Kelola Reservasi</h1>
                <p class="mt-2 max-w-[60ch] text-base leading-relaxed text-villa-muted">
                    Pantau seluruh reservasi online dan offline, jadwal menginap, serta status pembayaran.
                </p>
            </div>
            <a href="{{ route('admin.schedule') }}#reservasi-offline" class="villa-btn-primary w-full justify-center sm:w-auto">
                <x-icon name="plus" class="size-4" /> Catat reservasi offline
            </a>
        </header>

        <section aria-label="Ringkasan reservasi" class="grid grid-cols-1 gap-4 sm:grid-cols-3 lg:gap-6">
            <div class="rounded-2xl border border-villa-line bg-villa-card p-5 sm:p-6">
                <span class="text-[13px] font-medium text-villa-muted">Total reservasi</span>
                <p class="mt-3 text-3xl font-semibold tracking-tight tabular-nums text-villa-ink">{{ $stats['total'] }}</p>
                <p class="mt-1.5 text-sm text-villa-muted">Seluruh reservasi tercatat</p>
            </div>

            <div class="rounded-2xl border border-villa-line bg-villa-card p-5 sm:p-6">
                <span class="text-[13px] font-medium text-villa-muted">Menunggu persetujuan</span>
                <p class="mt-3 text-3xl font-semibold tracking-tight tabular-nums text-amber-800">{{ $stats['pending'] }}</p>
                <p class="mt-1.5 text-sm text-villa-muted">Perlu ditinjau admin</p>
            </div>

            <div class="rounded-2xl border border-villa-line bg-villa-card p-5 sm:p-6">
                <span class="text-[13px] font-medium text-villa-muted">Terkonfirmasi</span>
                <p class="mt-3 text-3xl font-semibold tracking-tight tabular-nums text-emerald-800">{{ $stats['confirmed'] }}</p>
                <p class="mt-1.5 text-sm text-villa-muted">Kamar sudah terkunci</p>
            </div>
        </section>

        <section aria-label="Daftar reservasi" class="overflow-hidden rounded-2xl border border-villa-line bg-villa-card">
            <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-villa-line px-4 py-4 sm:px-6">
                <h2 class="text-lg font-semibold tracking-tight text-villa-ink">Daftar reservasi</h2>
                <p class="text-sm tabular-nums text-villa-muted">
                    {{ $reservations->total() }} reservasi {{ $filters === [] ? 'tercatat' : 'ditemukan' }}
                </p>
            </div>

            <form method="GET" action="{{ route('admin.reservations.index') }}"
                class="grid grid-cols-1 items-end gap-3 border-b border-villa-line bg-villa-cream/35 p-4 sm:grid-cols-2 sm:p-6 xl:grid-cols-[minmax(0,1.5fr)_repeat(3,minmax(0,1fr))]">
                <div>
                    <label for="reservation-search" class="mb-1.5 block text-sm font-medium text-villa-ink">Nama tamu</label>
                    <input type="search" id="reservation-search" name="q" value="{{ $search }}" maxlength="100"
                        placeholder="Cari nama tamu"
                        class="min-h-11 w-full rounded-lg border border-villa-line bg-white px-3.5 py-2 text-sm text-villa-ink transition-colors hover:border-villa-accent/55 focus:border-villa-accent">
                </div>
                <div>
                    <label for="reservation-source" class="mb-1.5 block text-sm font-medium text-villa-ink">Sumber</label>
                    <select id="reservation-source" name="source"
                        class="min-h-11 w-full rounded-lg border border-villa-line bg-white px-3.5 py-2 text-sm text-villa-ink transition-colors hover:border-villa-accent/55 focus:border-villa-accent">
                        <option value="">Semua sumber</option>
                        <option value="offline" @selected($source === 'offline')>Offline</option>
                        <option value="online" @selected($source === 'online')>Online</option>
                    </select>
                </div>
                <div>
                    <label for="reservation-period" class="mb-1.5 block text-sm font-medium text-villa-ink">Tanggal check-out</label>
                    <select id="reservation-period" name="period"
                        class="min-h-11 w-full rounded-lg border border-villa-line bg-white px-3.5 py-2 text-sm text-villa-ink transition-colors hover:border-villa-accent/55 focus:border-villa-accent">
                        <option value="">Semua tanggal</option>
                        <option value="upcoming" @selected($period === 'upcoming')>Setelah hari ini</option>
                        <option value="past" @selected($period === 'past')>Hari ini atau sebelumnya</option>
                    </select>
                </div>
                <div>
                    <label for="reservation-status" class="mb-1.5 block text-sm font-medium text-villa-ink">Status</label>
                    <select id="reservation-status" name="status"
                        class="min-h-11 w-full rounded-lg border border-villa-line bg-white px-3.5 py-2 text-sm text-villa-ink transition-colors hover:border-villa-accent/55 focus:border-villa-accent">
                        <option value="">Semua status</option>
                        @foreach (\App\Enums\ReservationStatus::cases() as $reservationStatus)
                            <option value="{{ $reservationStatus->value }}" @selected($status === $reservationStatus->value)>{{ $reservationStatus->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:col-span-2 xl:col-span-4">
                    <button type="submit" class="villa-btn-primary flex-1 justify-center sm:flex-none">
                        <x-icon name="search" class="size-4" /> Cari
                    </button>
                    @if ($filters !== [])
                        <a href="{{ route('admin.reservations.index') }}" class="villa-btn-secondary flex-1 justify-center sm:flex-none">Reset</a>
                    @endif
                </div>
            </form>

            @if ($reservations->isNotEmpty())
                {{-- Mobile card layout --}}
                <ul class="divide-y divide-villa-line md:hidden">
                    @foreach ($reservations as $reservation)
                        @php
                            $nights = (int) $reservation->check_in->diffInDays($reservation->check_out);
                            $detailUrl = route('admin.reservations.show', ['reservation' => $reservation] + $filters + ['page' => $reservations->currentPage() > 1 ? $reservations->currentPage() : null]);
                        @endphp
                        <li class="flex flex-col gap-3 px-4 py-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-[12px] font-medium tabular-nums text-villa-muted">Reservasi #{{ $reservation->id }}</p>
                                    <p class="mt-0.5 font-semibold wrap-anywhere text-villa-ink">{{ $reservation->guest_name }}</p>
                                    <p class="mt-0.5 text-[13px] text-villa-muted">{{ $reservation->units->pluck('name')->join(', ') ?: 'Kamar belum tercatat' }}</p>
                                </div>
                                <span class="inline-flex shrink-0 rounded-md bg-villa-tint px-2.5 py-1 text-xs font-semibold text-villa-muted">
                                    {{ ucfirst($reservation->source) }}
                                </span>
                            </div>

                            <div class="text-sm tabular-nums text-villa-ink">
                                <time datetime="{{ $reservation->check_in->toDateString() }}">{{ $reservation->check_in->locale('id')->translatedFormat('d F Y') }}</time>
                                –
                                <time datetime="{{ $reservation->check_out->toDateString() }}">{{ $reservation->check_out->locale('id')->translatedFormat('d F Y') }}</time>
                                <span class="text-villa-muted">· {{ $nights }} malam</span>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                <x-reservation-status :status="$reservation->status" />
                                @if ($reservation->source === 'online')
                                    <x-payment-status :status="$reservation->payment?->status" />
                                @endif
                            </div>

                            @if ($reservation->total_amount !== null)
                                <p class="text-sm font-semibold tabular-nums text-villa-ink">
                                    Rp {{ number_format($reservation->total_amount, 0, ',', '.') }}
                                </p>
                            @endif

                            <a href="{{ $detailUrl }}"
                                aria-label="Lihat detail reservasi {{ $reservation->id }}"
                                class="villa-btn-secondary min-h-11 w-full justify-center text-sm">
                                <span>Detail</span>
                                <x-icon name="arrow-right" class="size-4" />
                            </a>
                        </li>
                    @endforeach
                </ul>

                {{-- Tablet & desktop table layout --}}
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full min-w-[52rem] border-collapse text-left">
                        <thead>
                            <tr class="border-b border-villa-line bg-villa-cream/60 text-[13px] font-medium text-villa-muted">
                                <th scope="col" class="px-6 py-3.5">Tamu &amp; kamar</th>
                                <th scope="col" class="px-6 py-3.5 whitespace-nowrap">Jadwal menginap</th>
                                <th scope="col" class="px-6 py-3.5 whitespace-nowrap">Sumber</th>
                                <th scope="col" class="px-6 py-3.5 whitespace-nowrap">Status</th>
                                <th scope="col" class="px-6 py-3.5 text-right whitespace-nowrap">Total</th>
                                <th scope="col" class="px-6 py-3.5 text-right whitespace-nowrap">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-villa-line text-sm">
                            @foreach ($reservations as $reservation)
                                @php
                                    $nights = (int) $reservation->check_in->diffInDays($reservation->check_out);
                                    $detailUrl = route('admin.reservations.show', ['reservation' => $reservation] + $filters + ['page' => $reservations->currentPage() > 1 ? $reservations->currentPage() : null]);
                                @endphp
                                <tr class="transition-colors hover:bg-villa-cream/50">
                                    <td class="px-6 py-4">
                                        <p class="text-[12px] font-medium tabular-nums text-villa-muted">#{{ $reservation->id }}</p>
                                        <p class="mt-0.5 font-semibold wrap-anywhere text-villa-ink">{{ $reservation->guest_name }}</p>
                                        <p class="mt-0.5 text-[13px] text-villa-muted">{{ $reservation->units->pluck('name')->join(', ') ?: 'Kamar belum tercatat' }}</p>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <p class="tabular-nums text-villa-ink">
                                            <time datetime="{{ $reservation->check_in->toDateString() }}">{{ $reservation->check_in->locale('id')->translatedFormat('d M Y') }}</time>
                                            –
                                            <time datetime="{{ $reservation->check_out->toDateString() }}">{{ $reservation->check_out->locale('id')->translatedFormat('d M Y') }}</time>
                                        </p>
                                        <p class="mt-0.5 text-[13px] tabular-nums text-villa-muted">{{ $nights }} malam</p>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex rounded-md bg-villa-tint px-2.5 py-1 text-xs font-semibold text-villa-muted">
                                            {{ ucfirst($reservation->source) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <x-reservation-status :status="$reservation->status" />
                                            @if ($reservation->source === 'online')
                                                <x-payment-status :status="$reservation->payment?->status" />
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-right whitespace-nowrap tabular-nums">
                                        @if ($reservation->total_amount !== null)
                                            <span class="font-semibold text-villa-ink">Rp {{ number_format($reservation->total_amount, 0, ',', '.') }}</span>
                                        @else
                                            <span class="text-villa-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right whitespace-nowrap">
                                        <a href="{{ $detailUrl }}"
                                            aria-label="Lihat detail reservasi {{ $reservation->id }}"
                                            class="villa-btn-secondary min-h-10 text-sm">
                                            <span>Detail</span>
                                            <x-icon name="arrow-right" class="size-4" />
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="px-4 py-10 text-base text-villa-muted sm:px-6">
                    @if ($reservations->total() > 0)
                        Tidak ada reservasi pada halaman ini.
                    @elseif ($filters !== [])
                        Reservasi tidak ditemukan. Coba ubah filter pencarian.
                    @else
                        Belum ada reservasi yang tercatat.
                    @endif
                </p>
            @endif

            @if ($reservations->hasPages())
                <nav aria-label="Halaman daftar reservasi"
                    class="flex flex-col gap-3 border-t border-villa-line px-4 py-4 text-sm text-villa-muted sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <p class="tabular-nums">
                        @if ($reservations->isNotEmpty())
                            Menampilkan {{ $reservations->firstItem() }}–{{ $reservations->lastItem() }} dari {{ $reservations->total() }} reservasi
                        @endif
                    </p>
                    <div class="flex w-full flex-wrap gap-2 sm:w-auto">
                        @if ($reservations->currentPage() > $reservations->lastPage())
                            <a href="{{ $reservations->url(1) }}" class="villa-btn-secondary flex-1 justify-center sm:flex-none">Halaman pertama</a>
                        @elseif ($reservations->previousPageUrl())
                            <a href="{{ $reservations->previousPageUrl() }}" rel="prev" class="villa-btn-secondary flex-1 justify-center sm:flex-none">Sebelumnya</a>
                        @endif
                        @if ($reservations->nextPageUrl())
                            <a href="{{ $reservations->nextPageUrl() }}" rel="next" class="villa-btn-secondary flex-1 justify-center sm:flex-none">Berikutnya</a>
                        @endif
                    </div>
                </nav>
            @endif
        </section>
    </div>
</x-layouts.dashboard>
