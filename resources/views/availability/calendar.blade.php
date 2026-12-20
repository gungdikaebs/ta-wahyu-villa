@php
    $title = $staff ? 'Jadwal Villa' : 'Ketersediaan Kamar';
    $routeName = request()->route()->getName();
    $dates = array_filter(['check_in' => $checkIn, 'check_out' => $checkOut, 'guests' => $guests]);
    $inputClass = 'block min-h-11 w-full min-w-0 rounded-lg border border-villa-muted/60 bg-villa-card px-3 py-2 text-sm text-villa-ink';
    $buttonClass = 'inline-flex min-h-11 cursor-pointer items-center justify-center rounded-lg bg-villa-accent px-4 py-2 text-sm font-semibold text-villa-accent-ink hover:bg-villa-dark';
    $navigationClass = 'inline-flex min-h-11 items-center rounded-lg border border-villa-line px-3 text-sm font-semibold text-villa-accent hover:bg-villa-tint';
@endphp

<x-dynamic-component :component="$staff ? 'layouts.dashboard' : 'layouts.public-site'" :title="$title">
    <section class="{{ $staff ? '' : 'villa-wrap py-10 sm:py-14 lg:py-16' }} flex flex-col gap-7 sm:gap-10">
        <header>
            @if ($staff)
                <a href="{{ route($admin ? 'admin.dashboard' : 'owner.dashboard') }}"
                    class="mb-3 inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-villa-accent hover:underline">← Dashboard</a>
            @endif
            <h1 class="{{ $staff ? 'text-3xl' : 'villa-serif text-4xl sm:text-5xl' }} font-bold tracking-tight">{{ $title }}</h1>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-villa-muted">
                @if ($admin)
                    Lihat jadwal setiap kamar dan catat reservasi dari luar website.
                @elseif ($staff)
                    Pantau malam yang tersedia dan yang sudah terisi di setiap kamar.
                @else
                    Periksa tanggal menginap di Wahyu Villa Canggu. Semua tanggal mengikuti waktu Bali.
                @endif
            </p>
            @if ($admin && $units->isNotEmpty())
                <a href="#reservasi-offline" class="{{ $buttonClass }} mt-4">Tambah reservasi offline</a>
            @endif
        </header>

        @if ($errors->has('month'))
            <p role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first('month') }}</p>
        @endif

        @if (! $staff)
            <form method="GET" action="{{ route('availability.index') }}"
                class="grid items-start gap-4 rounded-2xl border border-villa-line bg-villa-card p-4 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto] sm:p-5">
                <div>
                    <label for="check-in" class="mb-1.5 block text-sm font-semibold">Check-in</label>
                    <input id="check-in" name="check_in" type="date" min="{{ $today }}" required
                        value="{{ is_string(old('check_in')) ? old('check_in') : $checkIn }}" class="{{ $inputClass }}"
                        @error('check_in') aria-invalid="true" aria-describedby="check-in-error" @enderror>
                    @error('check_in') <p id="check-in-error" class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="check-out" class="mb-1.5 block text-sm font-semibold">Check-out</label>
                    <input id="check-out" name="check_out" type="date" min="{{ $today }}" required
                        value="{{ is_string(old('check_out')) ? old('check_out') : $checkOut }}" class="{{ $inputClass }}"
                        @error('check_out') aria-invalid="true" aria-describedby="check-out-error" @enderror>
                    @error('check_out') <p id="check-out-error" class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="availability-guests" class="mb-1.5 block text-sm font-semibold">Jumlah tamu (opsional)</label>
                    <input id="availability-guests" name="guests" type="number" min="1" max="20"
                        value="{{ is_scalar(old('guests')) ? old('guests') : $guests }}" class="{{ $inputClass }}" @error('guests') aria-invalid="true" @enderror>
                    @error('guests') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="{{ $buttonClass }} lg:mt-[1.625rem]">Cek ketersediaan</button>
            </form>

            @if ($checkIn !== null && $units->isNotEmpty())
                <section aria-labelledby="hasil-cek" class="rounded-2xl border border-villa-line bg-villa-card p-4 sm:p-5">
                    <h2 id="hasil-cek" class="text-lg font-bold">Hasil pengecekan</h2>
                    <p class="mt-1 text-sm text-villa-muted"><time datetime="{{ $checkIn }}">{{ $checkIn }}</time> hingga <time datetime="{{ $checkOut }}">{{ $checkOut }}</time></p>
                    <ul class="mt-3 grid gap-3 sm:grid-cols-2">
                        @foreach ($units as $unit)
                            <li data-unit-result="{{ $unit->id }}" class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-villa-line px-3 py-2">
                                <span class="text-sm font-semibold">{{ $unit->name }}</span>
                                @if (isset($unavailable[$unit->id]))
                                    <span class="rounded-md bg-red-50 px-2 py-1 text-xs font-semibold text-red-800">Tidak tersedia</span>
                                @elseif ($unit->nightly_rate === null || $unit->nightly_rate <= 0)
                                    <span class="rounded-md bg-stone-100 px-2 py-1 text-xs font-semibold text-stone-700">Tarif belum tersedia</span>
                                @elseif ($guests !== null && $unit->capacity === null)
                                    <span class="rounded-md bg-stone-100 px-2 py-1 text-xs font-semibold text-stone-700">Kapasitas belum diatur</span>
                                @elseif ($guests !== null && $unit->capacity < $guests)
                                    <span class="rounded-md bg-amber-50 px-2 py-1 text-xs font-semibold text-amber-900">Kapasitas tidak mencukupi</span>
                                @else
                                    <span class="rounded-md bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-800">Tersedia</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    @php
                        $bookableRooms = $units->filter(fn ($unit) => !isset($unavailable[$unit->id]) && $unit->nightly_rate > 0 && ($guests === null || $unit->capacity !== null));
                        $canBook = $bookableRooms->isNotEmpty() && ($guests === null || $bookableRooms->sum('capacity') >= $guests);
                    @endphp
                    @if ($canBook && (auth()->guest() || auth()->user()->isUser()))
                        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-villa-line pt-4">
                            <p class="max-w-lg text-sm text-villa-muted">Pilih satu atau dua kamar sesuai kapasitas total. Reservasi akan dikunci setelah admin menyetujui pengajuan Anda.</p>
                            <a href="{{ route('reservations.create', $dates) }}" class="{{ $buttonClass }}">Ajukan reservasi <span class="ml-2" aria-hidden="true">→</span></a>
                        </div>
                    @elseif (!$canBook)
                        <p class="mt-4 text-sm text-villa-muted">Belum ada kamar yang memenuhi tanggal dan kapasitas yang dipilih.</p>
                    @endif
                </section>
            @endif
        @endif

        <section aria-labelledby="judul-kalender" class="flex flex-col gap-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-medium text-villa-muted">Kalender per kamar</p>
                    <h2 id="judul-kalender" class="text-2xl font-bold">{{ $monthLabel }}</h2>
                </div>
                <nav aria-label="Navigasi bulan" class="flex flex-wrap gap-2">
                    @if ($previousMonth !== null)
                        <a class="{{ $navigationClass }}" href="{{ route($routeName, ['month' => $previousMonth] + $dates) }}">Bulan lalu</a>
                    @endif
                    @if ($nextMonth !== null)
                        <a class="{{ $navigationClass }}" href="{{ route($routeName, ['month' => $nextMonth] + $dates) }}">Bulan berikutnya</a>
                    @endif
                </nav>
            </div>

            <ul aria-label="Keterangan status tanggal" class="flex flex-wrap gap-x-4 gap-y-1 text-xs font-medium text-villa-muted">
                <li><span aria-hidden="true" class="font-bold text-emerald-800">✓</span> Tersedia</li>
                <li><span aria-hidden="true" class="font-bold text-amber-900">…</span> Menunggu pembayaran (terkunci)</li>
                <li><span aria-hidden="true" class="font-bold text-red-800">×</span> Terisi</li>
                @unless ($staff)
                    <li><span aria-hidden="true">–</span> Lewat</li>
                @endunless
            </ul>

            <div class="grid gap-4 md:grid-cols-2">
                @forelse ($units as $unit)
                    <x-unit-availability-calendar :unit="$unit" :days="$calendar[$unit->id]" :month-label="$monthLabel" />
                @empty
                    <p class="rounded-xl border border-villa-line bg-villa-card p-4 text-sm text-villa-muted">Data kamar belum tersedia.</p>
                @endforelse
            </div>
        </section>

        @if ($admin)
            @include('availability.offline-reservations')
        @endif
    </section>
</x-dynamic-component>
