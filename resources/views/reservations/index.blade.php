<x-layouts.dashboard title="Reservasi Saya">
    <div class="flex flex-col gap-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-villa-ink sm:text-[1.75rem]">{{ __('Reservasi Saya') }}</h1>
                <p class="mt-1.5 text-sm text-villa-muted">{{ __('Pantau tanggal, status reservasi, dan pembayaran Anda.') }}</p>
            </div>
            <a href="{{ route('reservations.create') }}" class="villa-btn-primary">
                <x-icon name="plus" class="size-4" /> {{ __('Reservasi baru') }}
            </a>
        </header>

        @if (session('status'))
            <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ __(session('status')) }}</p>
        @endif

        <section aria-label="{{ __('Riwayat reservasi') }}" class="overflow-hidden rounded-2xl border border-villa-line bg-villa-card">
            <div class="border-b border-villa-line px-4 py-4 text-sm text-villa-muted sm:px-6">
                {{ $reservations->total() }} {{ __('reservasi') }}
            </div>
            <div class="divide-y divide-villa-line">
                @forelse ($reservations as $reservation)
                    <article class="grid gap-3 px-4 py-4 sm:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)_auto] sm:items-center sm:px-6">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-villa-muted">{{ __('Reservasi') }} #{{ $reservation->id }}</p>
                            <p class="mt-1 font-semibold wrap-anywhere text-villa-ink">{{ $reservation->units->pluck('name')->join(', ') ?: __('Kamar belum tercatat') }}</p>
                        </div>
                        <div>
                            <p class="mb-1.5 text-sm tabular-nums text-villa-ink">
                                <time datetime="{{ $reservation->check_in->toDateString() }}">{{ $reservation->check_in->locale(app()->getLocale())->translatedFormat('d F Y') }}</time>
                                –
                                <time datetime="{{ $reservation->check_out->toDateString() }}">{{ $reservation->check_out->locale(app()->getLocale())->translatedFormat('d F Y') }}</time>
                            </p>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <x-reservation-status :status="$reservation->status" />
                                <x-payment-status :status="$reservation->payment?->status" />
                            </div>
                            @if ($reservation->total_amount !== null)
                                <p class="mt-1.5 text-sm font-semibold tabular-nums text-villa-ink">Rp {{ number_format($reservation->total_amount, 0, ',', '.') }}</p>
                            @endif
                        </div>
                        <a href="{{ route('reservations.show', $reservation) }}" aria-label="{{ __('Detail reservasi') }} {{ $reservation->id }}"
                            class="villa-btn-secondary justify-self-start sm:justify-self-end">
                            {{ __('Detail') }} <x-icon name="arrow-right" class="size-4" />
                        </a>
                    </article>
                @empty
                    <div class="flex flex-col items-start gap-3 px-4 py-8 sm:px-6">
                        @if ($reservations->total() > 0)
                            <p class="text-sm text-villa-muted">{{ __('Tidak ada reservasi pada halaman ini.') }}</p>
                        @else
                            <p class="text-sm text-villa-muted">{{ __('Anda belum memiliki reservasi online.') }}</p>
                            <a href="{{ route('reservations.create') }}" class="villa-btn-secondary">{{ __('Ajukan reservasi pertama') }}</a>
                        @endif
                    </div>
                @endforelse
            </div>
            @if ($reservations->hasPages())
                <nav aria-label="Halaman riwayat reservasi" class="flex flex-wrap items-center justify-between gap-3 border-t border-villa-line px-4 py-4 text-sm text-villa-muted sm:px-6">
                    <div class="flex flex-wrap gap-2">
                        @if ($reservations->currentPage() > $reservations->lastPage())
                            <a href="{{ $reservations->url(1) }}" class="villa-btn-secondary">{{ __('Halaman pertama') }}</a>
                        @elseif ($reservations->previousPageUrl())
                            <a href="{{ $reservations->previousPageUrl() }}" rel="prev" class="villa-btn-secondary">{{ __('Sebelumnya') }}</a>
                        @endif
                        @if ($reservations->nextPageUrl())
                            <a href="{{ $reservations->nextPageUrl() }}" rel="next" class="villa-btn-secondary">{{ __('Berikutnya') }}</a>
                        @endif
                    </div>
                </nav>
            @endif
        </section>
    </div>
</x-layouts.dashboard>
