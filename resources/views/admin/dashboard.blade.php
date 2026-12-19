<x-layouts.dashboard title="Admin Dashboard">
    <div class="flex flex-col gap-8">
        <header class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="max-w-2xl">
                <p class="text-[13px] font-medium text-villa-muted">Panel admin · {{ $user->name }}</p>
                <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-villa-ink sm:text-[1.75rem]">
                    Dashboard Administrator
                </h1>
                <p class="mt-2 text-base leading-relaxed text-villa-muted">
                    Ringkasan kamar, jadwal menginap, dan pelanggan terdaftar di Wahyu Villa Canggu.
                </p>
            </div>

            <div class="flex flex-col gap-2.5 sm:flex-row sm:shrink-0">
                <a href="{{ route('admin.villa-units.index') }}" class="villa-btn-secondary w-full sm:w-auto">
                    <x-icon name="building" class="size-4 text-villa-muted" />
                    <span>Kelola kamar</span>
                </a>
                <a href="{{ route('admin.schedule') }}#reservasi-offline" class="villa-btn-primary w-full sm:w-auto">
                    <span>Tambah reservasi offline</span>
                    <x-icon name="arrow-right" class="villa-arrow size-4" />
                </a>
            </div>
        </header>

        <section aria-label="Ringkasan statistik" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:gap-6 xl:grid-cols-4">
            <a href="{{ route('admin.villa-units.index') }}"
                class="villa-card-link group flex flex-col justify-between rounded-2xl border border-villa-line bg-villa-card p-6">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[13px] font-medium text-villa-muted">Kamar villa</span>
                    <x-icon name="arrow-right" class="villa-arrow size-4 text-villa-muted group-hover:text-villa-accent" />
                </div>
                <p class="mt-4 text-3xl font-semibold tracking-tight tabular-nums text-villa-ink">{{ $totalUnits }}</p>
                <p class="mt-2 text-[15px] text-villa-ink/80">Kamar aktif untuk pemesanan</p>
            </a>

            <a href="{{ route('admin.reservations.index', ['period' => 'upcoming', 'status' => 'confirmed']) }}"
                class="villa-card-link group flex flex-col justify-between rounded-2xl border border-villa-line bg-villa-card p-6">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[13px] font-medium text-villa-muted">Reservasi mendatang</span>
                    <x-icon name="arrow-right" class="villa-arrow size-4 text-villa-muted group-hover:text-villa-accent" />
                </div>
                <p class="mt-4 text-3xl font-semibold tracking-tight tabular-nums text-villa-ink">{{ $upcomingReservationsCount }}</p>
                <p class="mt-2 text-[15px] text-villa-ink/80">Check-out setelah hari ini</p>
            </a>

            <a href="{{ route('admin.customers.index') }}"
                class="villa-card-link group flex flex-col justify-between rounded-2xl border border-villa-line bg-villa-card p-6">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[13px] font-medium text-villa-muted">Pelanggan terdaftar</span>
                    <x-icon name="arrow-right" class="villa-arrow size-4 text-villa-muted group-hover:text-villa-accent" />
                </div>
                <p class="mt-4 text-3xl font-semibold tracking-tight tabular-nums text-villa-ink">{{ $totalCustomers }}</p>
                <p class="mt-2 text-[15px] text-villa-ink/80">Lihat daftar pelanggan</p>
            </a>

            <div class="flex flex-col justify-between rounded-2xl border border-villa-line bg-villa-card p-6">
                <span class="text-[13px] font-medium text-villa-muted">Hak akses aktif</span>
                <p class="mt-4 text-2xl font-semibold tracking-tight text-villa-accent">{{ $user->role->label() }}</p>
                <p class="mt-2 truncate text-[15px] text-villa-ink/80">{{ $user->email }}</p>
            </div>
        </section>

        <section aria-label="Pengajuan menunggu konfirmasi" class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-villa-line bg-villa-card p-5 sm:p-6">
            <div class="flex items-center gap-4">
                <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-amber-100 text-amber-900">
                    <x-icon name="clipboard" class="size-6" />
                </span>
                <div>
                    <p class="font-semibold text-villa-ink">{{ $pendingReservationsCount }} pengajuan menunggu konfirmasi</p>
                    <p class="mt-1 text-sm text-villa-muted">Tinjau pengajuan online sebelum kamar dikunci pada kalender.</p>
                </div>
            </div>
            <a href="{{ route('admin.reservations.index', ['source' => 'online', 'status' => 'pending']) }}" class="villa-btn-secondary">Tinjau pengajuan <x-icon name="arrow-right" class="size-4" /></a>
        </section>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <section aria-labelledby="admin-units-heading"
                class="overflow-hidden rounded-2xl border border-villa-line bg-villa-card xl:col-span-2">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-villa-line px-6 py-5">
                    <div>
                        <h2 id="admin-units-heading" class="text-lg font-semibold tracking-tight text-villa-ink">
                            Daftar kamar
                        </h2>
                        <p class="mt-0.5 text-sm text-villa-muted">Kapasitas tamu dan tarif per malam per kamar.</p>
                    </div>
                    <a href="{{ route('admin.villa-units.index') }}" class="villa-link min-h-11 text-sm font-semibold text-villa-accent">
                        <span>Kelola semua kamar</span>
                        <x-icon name="arrow-right" class="villa-arrow size-4" />
                    </a>
                </div>

                @if ($units->isEmpty())
                    <div class="px-6 py-10 text-center text-base text-villa-muted">
                        Data kamar belum tersedia.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left">
                            <thead>
                                <tr class="border-b border-villa-line bg-villa-cream/60 text-[13px] font-medium text-villa-muted">
                                    <th scope="col" class="px-6 py-3.5">Nama kamar</th>
                                    <th scope="col" class="px-6 py-3.5">Kapasitas</th>
                                    <th scope="col" class="px-6 py-3.5">Tarif per malam</th>
                                    <th scope="col" class="px-6 py-3.5 text-right">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-villa-line text-[15px]">
                                @foreach ($units as $unit)
                                    <tr class="transition-colors hover:bg-villa-cream/50">
                                        <td class="px-6 py-4 font-semibold text-villa-ink">
                                            {{ $unit->name }}
                                        </td>
                                        <td class="px-6 py-4 tabular-nums text-villa-ink/80">
                                            @if ($unit->capacity !== null)
                                                {{ $unit->capacity }} tamu
                                            @else
                                                <span class="rounded-md bg-villa-tint px-2.5 py-1 text-[13px] font-medium text-villa-muted">
                                                    Belum diatur
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 font-medium tabular-nums text-villa-ink">
                                            @if ($unit->nightly_rate !== null)
                                                Rp {{ number_format($unit->nightly_rate, 0, ',', '.') }}
                                            @else
                                                <span class="rounded-md bg-villa-tint px-2.5 py-1 text-[13px] font-medium text-villa-muted">
                                                    Belum diatur
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <a href="{{ route('admin.villa-units.edit', $unit) }}"
                                                class="villa-link min-h-11 text-sm font-semibold text-villa-accent">
                                                Edit kamar
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section aria-labelledby="admin-reservations-heading"
                class="flex flex-col rounded-2xl border border-villa-line bg-villa-card">
                <div class="flex items-center justify-between gap-3 border-b border-villa-line px-6 py-5">
                    <div>
                        <h2 id="admin-reservations-heading" class="text-lg font-semibold tracking-tight text-villa-ink">
                            Jadwal mendatang
                        </h2>
                        <p class="mt-0.5 text-sm text-villa-muted">Reservasi aktif dan berikutnya.</p>
                    </div>
                    <a href="{{ route('admin.schedule') }}" class="villa-link min-h-11 text-sm font-semibold text-villa-accent">
                        <span>Buka kalender</span>
                        <x-icon name="arrow-right" class="villa-arrow size-4" />
                    </a>
                </div>

                @if ($recentReservations->isEmpty())
                    <div class="flex flex-1 flex-col items-start justify-center gap-4 px-6 py-8">
                        <p class="text-[15px] leading-relaxed text-villa-muted">
                            Belum ada reservasi aktif atau mendatang yang tercatat.
                        </p>
                        <a href="{{ route('admin.schedule') }}#reservasi-offline" class="villa-btn-secondary w-full sm:w-auto">
                            Catat reservasi offline
                        </a>
                    </div>
                @else
                    <ul class="divide-y divide-villa-line">
                        @foreach ($recentReservations as $reservation)
                            <li class="flex flex-col gap-1.5 px-6 py-4">
                                <div class="flex items-center justify-between gap-2">
                                    <a href="{{ route('admin.reservations.show', $reservation) }}"
                                        class="min-w-0 truncate text-[15px] font-semibold text-villa-accent hover:underline">
                                        {{ $reservation->guest_name }}
                                    </a>
                                    <span class="shrink-0 rounded-md bg-villa-tint px-2.5 py-0.5 text-[13px] font-medium text-villa-muted">
                                        {{ ucfirst($reservation->source) }}
                                    </span>
                                </div>
                                <p class="text-sm text-villa-muted">
                                    {{ $reservation->units->pluck('name')->join(', ') ?: 'Kamar belum terhubung' }}
                                </p>
                                <p class="text-sm font-medium tabular-nums text-villa-ink/85">
                                    {{ $reservation->check_in->format('d/m/Y') }} – {{ $reservation->check_out->format('d/m/Y') }}
                                </p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-layouts.dashboard>
