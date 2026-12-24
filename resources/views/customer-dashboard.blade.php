<x-layouts.dashboard title="Dashboard">
    <div class="flex flex-col gap-8">
        <header class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="max-w-2xl">
                <p class="text-[13px] font-medium text-villa-muted">{{ __('Akun tamu') }} · {{ $user->email }}</p>
                <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-villa-ink sm:text-[1.75rem]">
                    {{ __('Selamat datang,') }} {{ $user->name }}
                </h1>
                <p class="mt-2 text-base leading-relaxed text-villa-muted">
                    {{ __('Anda masuk sebagai') }} <span class="font-semibold text-villa-ink">{{ __($user->role->label()) }}</span>{{ __('. Periksa jadwal kosong sebelum merencanakan masa menginap di Wahyu Villa Canggu.') }}
                </p>
            </div>

            <a href="{{ route('availability.index') }}" class="villa-btn-primary w-full sm:w-auto sm:shrink-0">
                <span>{{ __('Cek ketersediaan villa') }}</span>
                <x-icon name="arrow-right" class="villa-arrow size-4" />
            </a>
        </header>

        @if ($user->isUser())
            <section aria-labelledby="my-reservations-heading" class="overflow-hidden rounded-2xl border border-villa-line bg-villa-card">
                <div class="flex flex-col gap-4 border-b border-villa-line p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                    <div>
                        <h2 id="my-reservations-heading" class="text-lg font-semibold text-villa-ink">{{ __('Reservasi saya') }}</h2>
                        <p class="mt-1 text-sm text-villa-muted">{{ $pendingReservationsCount }} {{ __('pengajuan menunggu konfirmasi admin.') }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('reservations.index') }}" class="villa-btn-secondary">{{ __('Riwayat reservasi') }}</a>
                        <a href="{{ route('reservations.create') }}" class="villa-btn-primary">{{ __('Ajukan reservasi') }}</a>
                    </div>
                </div>
                <ul class="divide-y divide-villa-line">
                    @forelse ($recentReservations as $reservation)
                        <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6">
                            <div>
                                <a href="{{ route('reservations.show', $reservation) }}" class="font-semibold text-villa-accent hover:underline">{{ __('Reservasi') }} #{{ $reservation->id }}</a>
                                <p class="mt-1 text-sm text-villa-muted">{{ $reservation->units->pluck('name')->join(', ') }} · {{ $reservation->check_in->format('d/m/Y') }} – {{ $reservation->check_out->format('d/m/Y') }}</p>
                            </div>
                            <x-reservation-status :status="$reservation->status" />
                        </li>
                    @empty
                        <li class="px-5 py-6 text-sm text-villa-muted sm:px-6">{{ __('Anda belum memiliki reservasi online.') }}</li>
                    @endforelse
                </ul>
            </section>
        @endif

        <section aria-label="Informasi akun" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 lg:gap-6">
            <div class="rounded-2xl border border-villa-line bg-villa-card p-6">
                <span class="text-[13px] font-medium text-villa-muted">{{ __('Status akun') }}</span>
                <p class="mt-3 text-xl font-semibold text-emerald-700">{{ __('Aktif') }}</p>
                <p class="mt-2 text-[15px] text-villa-ink/80">{{ __('Akun dapat digunakan untuk masuk ke portal tamu.') }}</p>
            </div>

            <div class="rounded-2xl border border-villa-line bg-villa-card p-6">
                <span class="text-[13px] font-medium text-villa-muted">{{ __('Peran akun') }}</span>
                <p class="mt-3 text-xl font-semibold text-villa-ink">{{ __($user->role->label()) }}</p>
                <p class="mt-2 text-[15px] text-villa-ink/80">{{ __('Akses melihat katalog kamar dan ketersediaan.') }}</p>
            </div>

            <a href="{{ route('villas.index') }}"
                class="villa-card-link group flex flex-col justify-between rounded-2xl border border-villa-line bg-villa-card p-6">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[13px] font-medium text-villa-muted">{{ __('Katalog kamar') }}</span>
                    <x-icon name="arrow-right" class="villa-arrow size-4 text-villa-muted group-hover:text-villa-accent" />
                </div>
                <p class="mt-3 text-xl font-semibold text-villa-ink">{{ __('Kamar villa') }}</p>
                <p class="mt-2 text-[15px] text-villa-ink/80">{{ __('Lihat fasilitas, kapasitas, dan tarif malam.') }}</p>
            </a>
        </section>
    </div>
</x-layouts.dashboard>
