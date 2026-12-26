@php
    $title = $staff ? 'Jadwal Villa' : 'Ketersediaan Kamar';
    $routeName = request()->route()->getName();
    $dates = array_filter(['check_in' => $checkIn, 'check_out' => $checkOut, 'guests' => $guests]);
    $inputClass = 'block min-h-12 w-full min-w-0 rounded-lg border border-villa-line bg-white px-3.5 py-2 text-base text-villa-ink transition-colors hover:border-villa-accent/60 focus:border-villa-accent sm:text-sm';
    $buttonClass = 'inline-flex min-h-12 cursor-pointer items-center justify-center gap-2 rounded-lg bg-villa-accent px-5 py-2 text-sm font-semibold text-villa-accent-ink transition-colors hover:bg-villa-dark';
    $navigationClass = 'inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-villa-line bg-villa-card px-4 text-sm font-medium text-villa-ink transition-colors hover:bg-villa-tint';
    $stayNights = $checkIn !== null && $checkOut !== null
        ? (int) \Carbon\CarbonImmutable::parse($checkIn)->diffInDays(\Carbon\CarbonImmutable::parse($checkOut))
        : 0;
@endphp

<x-dynamic-component :component="$staff ? 'layouts.dashboard' : 'layouts.public-site'" :title="$title">
    <section class="{{ $staff ? '' : 'villa-wrap py-10 sm:py-14 lg:py-16' }} flex flex-col gap-8 sm:gap-10">
        <header @class(['flex flex-col gap-3', 'xl:flex-row xl:items-end xl:justify-between' => $admin, 'sm:flex-row sm:items-end sm:justify-between' => ! $admin])>
            <div>
                @if ($staff)
                    <a href="{{ route($admin ? 'admin.dashboard' : 'owner.dashboard') }}"
                        class="mb-3 inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-villa-accent hover:underline">← Dashboard</a>
                @else
                    <p class="text-[13px] font-medium text-villa-muted">{{ __('Kalender ketersediaan') }}</p>
                @endif
                <h1 class="{{ $staff ? 'text-3xl' : 'villa-serif text-4xl sm:text-5xl' }} mt-1 font-bold tracking-tight text-villa-dark">{{ __($title) }}</h1>
                <p class="mt-2 max-w-[60ch] text-base leading-relaxed text-villa-muted">
                    @if ($admin)
                        Atur jadwal kamar, catat reservasi offline, dan blok tanggal perbaikan.
                    @elseif ($staff)
                        {{ __('Pantau malam yang tersedia dan yang sudah terisi di setiap kamar.') }}
                    @else
                        {{ __('Periksa tanggal menginap di Wahyu Villa Canggu. Semua tanggal mengikuti waktu Bali (WITA).') }}
                    @endif
                </p>
            </div>
            @if ($admin && $units->isNotEmpty())
                <nav aria-label="Tindakan jadwal" class="flex flex-wrap gap-2 xl:justify-end">
                    <a href="#perbaikan" class="villa-btn-secondary w-full sm:w-auto">
                        <x-icon name="calendar" class="size-4" /> Blok tanggal perbaikan
                    </a>
                    <a href="#reservasi-offline" class="{{ $buttonClass }} w-full sm:w-auto">
                        <x-icon name="plus" class="size-4" /> Tambah reservasi offline
                    </a>
                </nav>
            @endif
        </header>

        @if ($errors->has('month'))
            <p role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">{{ $errors->first('month') }}</p>
        @endif

        @if (! $staff)
            <form method="GET" action="{{ route('availability.index') }}"
                class="grid items-start gap-4 rounded-2xl border border-villa-line bg-villa-card p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-[1fr_1fr_0.9fr_auto]">
                <div>
                    <label for="check-in" class="mb-1.5 block text-sm font-medium text-villa-ink">Check-in</label>
                    <input id="check-in" name="check_in" type="date" min="{{ $today }}" required
                        value="{{ is_string(old('check_in')) ? old('check_in') : $checkIn }}" class="{{ $inputClass }}"
                        @error('check_in') aria-invalid="true" aria-describedby="check-in-error" @enderror>
                    @error('check_in') <p id="check-in-error" class="mt-1 text-sm text-red-700">{{ __($message) }}</p> @enderror
                </div>
                <div>
                    <label for="check-out" class="mb-1.5 block text-sm font-medium text-villa-ink">Check-out</label>
                    <input id="check-out" name="check_out" type="date" min="{{ $today }}" required
                        value="{{ is_string(old('check_out')) ? old('check_out') : $checkOut }}" class="{{ $inputClass }}"
                        @error('check_out') aria-invalid="true" aria-describedby="check-out-error" @enderror>
                    @error('check_out') <p id="check-out-error" class="mt-1 text-sm text-red-700">{{ __($message) }}</p> @enderror
                </div>
                <div>
                    <label for="availability-guests" class="mb-1.5 block text-sm font-medium text-villa-ink">{{ __('Jumlah tamu (opsional)') }}</label>
                    <input id="availability-guests" name="guests" type="number" min="1" max="20" inputmode="numeric" placeholder="Mis. 2"
                        value="{{ is_scalar(old('guests')) ? old('guests') : $guests }}" class="{{ $inputClass }}" @error('guests') aria-invalid="true" @enderror>
                    @error('guests') <p class="mt-1 text-sm text-red-700">{{ __($message) }}</p> @enderror
                </div>
                <button type="submit" class="{{ $buttonClass }} lg:mt-[1.625rem]">
                    <x-icon name="search" class="size-4" /> {{ __('Cek ketersediaan') }}
                </button>
            </form>

            @if ($checkIn !== null && $units->isNotEmpty())
                <section aria-labelledby="hasil-cek" class="rounded-2xl border border-villa-line bg-villa-card p-5 sm:p-6">
                    <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-villa-line pb-4">
                        <div>
                            <h2 id="hasil-cek" class="villa-serif text-xl font-bold text-villa-dark">{{ __('Hasil pengecekan') }}</h2>
                            <p class="mt-1 text-sm tabular-nums text-villa-muted">
                                <time datetime="{{ $checkIn }}">{{ $checkIn }}</time> {{ __('hingga') }} <time datetime="{{ $checkOut }}">{{ $checkOut }}</time>
                                @if ($guests !== null)
                                    · {{ $guests }} {{ __('tamu') }}
                                @endif
                            </p>
                        </div>
                        @if ($stayNights > 0)
                            <span class="text-sm font-medium tabular-nums text-villa-ink">
                                {{ $stayNights }} {{ __('malam') }}
                            </span>
                        @endif
                    </div>

                    <ul class="divide-y divide-villa-line">
                        @foreach ($units as $unit)
                            <li data-unit-result="{{ $unit->id }}" class="flex flex-wrap items-center justify-between gap-3 py-4">
                                <div class="min-w-0">
                                    <p class="text-base font-semibold text-villa-ink">{{ $unit->name }}</p>
                                    <p class="mt-0.5 text-[13px] tabular-nums text-villa-muted">
                                        @if ($unit->capacity !== null)
                                            {{ __('Kapasitas') }} {{ $unit->capacity }} {{ __('tamu') }}
                                        @else
                                            {{ __('Kapasitas belum diatur') }}
                                        @endif
                                        @if ($unit->nightly_rate !== null && $unit->nightly_rate > 0)
                                            · Rp {{ number_format($unit->nightly_rate, 0, ',', '.') }} / malam
                                        @endif
                                    </p>
                                </div>
                                @if (isset($unavailable[$unit->id]))
                                    <span class="rounded-md bg-red-100/80 px-2.5 py-1 text-[13px] font-medium text-red-900">{{ __('Tidak tersedia') }}</span>
                                @elseif ($unit->nightly_rate === null || $unit->nightly_rate <= 0)
                                    <span class="rounded-md bg-stone-100 px-2.5 py-1 text-[13px] font-medium text-stone-700">{{ __('Tarif belum tersedia') }}</span>
                                @elseif ($guests !== null && $unit->capacity === null)
                                    <span class="rounded-md bg-stone-100 px-2.5 py-1 text-[13px] font-medium text-stone-700">{{ __(__('Kapasitas belum diatur')) }}</span>
                                @elseif ($guests !== null && $unit->capacity < $guests)
                                    <span class="rounded-md bg-amber-100/90 px-2.5 py-1 text-[13px] font-medium text-amber-950">{{ __('Kapasitas tidak mencukupi') }}</span>
                                @else
                                    <span class="rounded-md bg-emerald-100/80 px-2.5 py-1 text-[13px] font-medium text-emerald-900">{{ __('Tersedia') }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    @php
                        $bookableRooms = $units->filter(fn ($unit) => !isset($unavailable[$unit->id]) && $unit->nightly_rate > 0 && ($guests === null || $unit->capacity !== null));
                        $canBook = $bookableRooms->isNotEmpty() && ($guests === null || $bookableRooms->sum('capacity') >= $guests);
                    @endphp
                    @if ($canBook && (auth()->guest() || auth()->user()->isUser()))
                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-villa-line pt-4">
                            <p class="max-w-[54ch] text-sm text-villa-muted">{{ __('Pilih satu atau beberapa kamar sesuai kapasitas total. Reservasi dikunci setelah admin menyetujui pengajuan Anda.') }}</p>
                            <a href="{{ route('reservations.create', $dates) }}" class="{{ $buttonClass }}">
                                {{ __('Ajukan reservasi') }} <x-icon name="arrow-right" class="size-4" />
                            </a>
                        </div>
                    @elseif (!$canBook)
                        <p class="border-t border-villa-line pt-4 text-sm text-villa-muted">{{ __('Belum ada kamar yang memenuhi tanggal dan kapasitas yang dipilih.') }}</p>
                    @endif
                </section>
            @endif
        @endif

        <section aria-labelledby="judul-kalender" class="flex flex-col gap-5">
            <div class="flex flex-wrap items-end justify-between gap-4 border-b border-villa-line pb-4">
                <div>
                    <p class="text-[13px] font-medium text-villa-muted">{{ __('Kalender per kamar') }}</p>
                    <h2 id="judul-kalender" class="{{ $staff ? 'text-2xl font-bold' : 'villa-serif text-3xl font-bold' }} mt-1 tracking-tight text-villa-dark">{{ $monthLabel }}</h2>
                </div>
                <nav aria-label="{{ __('Navigasi bulan') }}" class="flex flex-wrap gap-2">
                    @if ($previousMonth !== null)
                        <a class="{{ $navigationClass }}" href="{{ route($routeName, ['month' => $previousMonth] + $dates) }}">
                            <span aria-hidden="true">←</span> {{ __('Bulan lalu') }}
                        </a>
                    @endif
                    @if ($nextMonth !== null)
                        <a class="{{ $navigationClass }}" href="{{ route($routeName, ['month' => $nextMonth] + $dates) }}">
                            {{ __('Bulan berikutnya') }} <span aria-hidden="true">→</span>
                        </a>
                    @endif
                </nav>
            </div>

            <ul aria-label="{{ __('Keterangan status tanggal') }}" class="flex flex-wrap items-center gap-x-6 gap-y-2 text-[13px] text-villa-muted">
                <li class="inline-flex items-center gap-2">
                    <span aria-hidden="true" class="size-3 rounded-[3px] border border-villa-line bg-villa-card"></span> {{ __('Tersedia') }}
                </li>
                <li class="inline-flex items-center gap-2">
                    <span aria-hidden="true" class="size-3 rounded-[3px] bg-amber-100/90"></span> {{ __('Menunggu pembayaran (terkunci)') }}
                </li>
                <li class="inline-flex items-center gap-2">
                    <span aria-hidden="true" class="size-3 rounded-[3px] bg-red-100/80"></span> {{ __('Terisi') }}
                </li>
                @if ($staff)
                    <li class="inline-flex items-center gap-2">
                        <span aria-hidden="true" class="size-3 rounded-[3px] bg-violet-100"></span> Perbaikan
                    </li>
                @else
                    <li class="inline-flex items-center gap-2">
                        <span aria-hidden="true" class="text-villa-muted/50">01</span> {{ __('Lewat') }}
                    </li>
                @endif
            </ul>

            <div class="grid gap-5 md:grid-cols-2 lg:gap-6">
                @forelse ($units as $unit)
                    <x-unit-availability-calendar :unit="$unit" :days="$calendar[$unit->id]" :month-label="$monthLabel" />
                @empty
                    <p class="rounded-2xl border border-villa-line bg-villa-card p-6 text-sm text-villa-muted">{{ __('Data kamar belum tersedia.') }}</p>
                @endforelse
            </div>
        </section>

        @if ($admin)
            @include('availability.maintenance')
            @include('availability.offline-reservations')
        @endif
    </section>
</x-dynamic-component>
