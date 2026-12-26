<x-layouts.public-site title="Wahyu Villa Canggu">
    <section aria-labelledby="villa-title" class="relative isolate overflow-hidden bg-villa-dark text-white">
        <img src="{{ asset('images/canggu-courtyard-preview.webp') }}" alt="" width="1774" height="887"
            class="absolute inset-0 -z-20 size-full object-cover object-[63%_60%] lg:object-center"
            fetchpriority="high">
        <div aria-hidden="true"
            class="absolute inset-0 -z-10 bg-linear-to-r from-[#21150d]/85 via-[#27190f]/60 to-[#291b10]/45 lg:via-[#24170d]/55 lg:via-40% lg:to-transparent lg:to-75%">
        </div>

        <div
            class="villa-wrap flex min-h-[max(40rem,calc(100svh-4.0625rem))] lg:min-h-[clamp(40rem,calc(100svh-4.0625rem),53rem)] flex-col gap-7 pt-12 pb-5 sm:gap-9 sm:pt-14 sm:pb-10 lg:pb-14">
            <div class="my-auto max-w-2xl" data-enter="copy">
                <p class="flex items-center gap-2 text-xs font-semibold tracking-[0.16em] uppercase">
                    <x-icon name="pin" /> Tibubeneng, Bali
                </p>
                <h1 id="villa-title"
                    class="villa-serif mt-5 text-[clamp(2.6rem,6.4vw,5.75rem)] leading-[1.04] tracking-[-0.045em] max-sm:text-[11.5vw]">
                    {{ __('Liburan tenang') }}<br>{{ __('di') }} <em>Canggu</em>
                </h1>
                <p class="mt-5 max-w-[42ch] text-base leading-relaxed text-pretty text-white sm:text-lg">
                    {{ __('Ruang menginap yang tenang di sudut Tibubeneng, cocok untuk beristirahat berdua maupun berlibur bersama keluarga.') }}
                </p>
                <a href="#pilihan-unit"
                    class="group mt-7 inline-flex min-h-12 items-center gap-4 rounded-xl border border-white/85 bg-villa-dark/25 px-6 text-sm font-semibold transition-colors hover:bg-villa-card hover:text-villa-dark">
                    {{ __('Lihat kamar') }} <x-icon name="arrow-right"
                        class="motion-safe:transition-transform motion-safe:group-hover:translate-x-1" />
                </a>
            </div>

            <form id="cek-tanggal" method="GET" action="{{ route('availability.index') }}"
                aria-label="{{ __('Cek ketersediaan kamar') }}"
                class="mx-auto grid w-full max-w-[66rem] scroll-mt-4 items-center gap-3 rounded-2xl bg-white p-4 text-villa-ink shadow-xl sm:grid-cols-2 sm:gap-5 sm:p-5 lg:grid-cols-[1fr_1fr_0.8fr_auto] lg:gap-6 lg:pl-7">
                @foreach (['check_in' => 'Check-in', 'check_out' => 'Check-out'] as $field => $label)
                    <label for="home-{{ $field }}"
                        class="flex min-w-0 items-center gap-3 border-b border-villa-line pb-2 sm:border-0 sm:pb-0 lg:border-r lg:pr-5">
                        <x-icon name="calendar" class="text-villa-accent" />
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-semibold">{{ __($label) }}</span>
                            <span class="relative block">
                                <input id="home-{{ $field }}" name="{{ $field }}" type="date"
                                    min="{{ today(config('app.villa_timezone'))->toDateString() }}" required
                                    class="block min-h-8 w-full min-w-0 cursor-pointer bg-white text-base text-villa-muted">
                                <span aria-hidden="true"
                                    class="villa-date-placeholder pointer-events-none absolute inset-y-0 left-0 hidden items-center bg-white text-villa-muted">{{ __('Pilih tanggal') }}</span>
                            </span>
                        </span>
                    </label>
                @endforeach
                <label for="home-guests" class="flex min-w-0 items-center gap-3">
                    <x-icon name="users" class="text-villa-accent" />
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold">{{ __('Jumlah tamu') }}</span>
                        <select id="home-guests" name="guests"
                            class="block min-h-8 w-full cursor-pointer bg-white text-base text-villa-muted">
                            @for ($count = 1; $count <= 20; $count++)
                                <option value="{{ $count }}" @selected($count === 2)>{{ $count }} {{ __('tamu') }}</option>
                            @endfor
                        </select>
                    </span>
                </label>
                <button type="submit"
                    class="inline-flex min-h-12 cursor-pointer items-center justify-center gap-2 rounded-xl bg-villa-accent px-6 text-base font-semibold text-white transition hover:bg-villa-dark motion-safe:active:scale-[0.98]">
                    <x-icon name="search" /> {{ __('Cek ketersediaan') }}
                </button>
            </form>
        </div>
    </section>

    <section id="tentang-villa" aria-labelledby="tentang-title"
        class="villa-wrap grid items-center gap-7 py-14 md:grid-cols-2 md:gap-12 lg:gap-20 lg:py-24">
        <img src="{{ asset('images/canggu-preview.webp') }}" alt="Ilustrasi paviliun tropis dengan kolam di halaman"
            width="1448" height="1086" class="aspect-[3/2] h-auto w-full rounded-2xl object-cover" loading="lazy">
        <div>
            <p class="villa-eyebrow">{{ __('Tentang villa') }}</p>
            <h2 id="tentang-title" class="villa-section-title">Wahyu Villa Canggu</h2>
            <p class="mt-5 max-w-[50ch] text-base leading-relaxed text-pretty text-villa-ink lg:text-lg">
                {{ __('Berlokasi di Jalan Raya Padonan, Tibubeneng, Wahyu Villa menawarkan tempat menginap yang tenang. Dekat dari suasana pantai Canggu, namun cukup teduh dari hiruk-pikuknya untuk tidur nyenyak setiap malam.') }}
            </p>
            <ul
                class="mt-6 grid grid-cols-2 gap-2 border-y border-villa-line py-5 text-center text-sm font-medium text-villa-accent lg:flex lg:flex-wrap lg:gap-6">
                <li class="flex flex-col items-center gap-2 lg:flex-row"><x-icon name="pin" /> Tibubeneng, Bali</li>
                <li class="flex flex-col items-center gap-2 lg:flex-row"><x-icon name="calendar" /> {{ __('Reservasi online') }}
                </li>
            </ul>
            <a href="#pilihan-unit" class="villa-home-link mt-4">
                {{ __('Lihat pilihan kamar') }} <x-icon name="arrow-right" />
            </a>
        </div>
    </section>

    <section id="pilihan-unit" aria-labelledby="units-title" class="bg-villa-card py-14 lg:py-20">
        <div class="villa-wrap">
            <div class="mb-7 flex flex-wrap items-end justify-between gap-x-5 gap-y-2 sm:mb-9">
                <div>
                    <p class="villa-eyebrow">{{ __('Menginap di Wahyu Villa') }}</p>
                    <h2 id="units-title" class="villa-section-title">{{ __('Pilihan kamar') }}</h2>
                </div>
                <a href="#cek-tanggal" class="villa-home-link"><x-icon name="calendar" /> {{ __('Pilih tanggal menginap') }}</a>
            </div>
            <div class="grid gap-7 md:grid-cols-2 lg:gap-9">
                @forelse ($units as $unit)
                    <x-villa-unit-card :unit="$unit" :summary="true" />
                @empty
                    <p class="text-villa-muted">{{ __('Informasi kamar belum tersedia.') }}</p>
                @endforelse
            </div>
        </div>
    </section>

    <div
        class="villa-wrap grid gap-14 py-14 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)] lg:gap-10 lg:py-24 xl:gap-16">
        <section aria-labelledby="home-calendar-title" class="flex min-w-0 flex-col">
            <p class="villa-eyebrow">{{ __('Kalender') }}</p>
            <h2 id="home-calendar-title" class="villa-section-title">{{ __('Jadwal kamar') }}</h2>
            <div class="mt-7 flex grow flex-col rounded-2xl border border-villa-line bg-villa-card p-5 sm:p-6">
                <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1 pb-4">
                    <div>
                        <h3 class="villa-serif text-2xl leading-tight font-bold tracking-tight text-villa-dark">
                            {{ $monthLabel }}
                        </h3>
                        <p class="mt-1 text-[13px] text-villa-muted">{{ __('Waktu Bali (WITA)') }}</p>
                    </div>
                    <a href="{{ route('availability.index') }}" class="villa-home-link shrink-0">{{ __('Kalender lengkap') }}
                        <x-icon name="arrow-right" /></a>
                </div>
                @if ($units->isNotEmpty())
                    <fieldset @class(['grid min-w-0 border-t border-villa-line pt-1', 'grid-cols-2' => $units->count() > 1, 'grid-cols-1' => $units->count() === 1])>
                        <legend class="sr-only">{{ __('Pilih kamar untuk melihat jadwal') }}</legend>
                        @foreach ($units as $unit)
                            <input type="radio" name="calendar-room" id="calendar-room-{{ $unit->id }}" value="{{ $unit->id }}"
                                @checked($loop->first) class="sr-only">
                            <label for="calendar-room-{{ $unit->id }}" class="villa-room-choice">{{ $unit->name }}</label>
                            <div class="villa-room-calendar pt-5 pb-4">
                                <x-unit-availability-calendar :unit="$unit" :days="$calendar[$unit->id]"
                                    :month-label="$monthLabel" :compact="true" />
                            </div>
                        @endforeach
                    </fieldset>
                    <ul aria-label="{{ __('Keterangan status tanggal') }}"
                        class="mt-auto flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-villa-line pt-4 text-[13px] text-villa-muted">
                        <li class="inline-flex items-center gap-2">
                            <span aria-hidden="true"
                                class="size-3 rounded-[3px] border border-villa-line bg-villa-card"></span> {{ __('Tersedia') }}
                        </li>
                        <li class="inline-flex items-center gap-2">
                            <span aria-hidden="true" class="size-3 rounded-[3px] bg-amber-100/90"></span> {{ __('Menunggu pembayaran (terkunci)') }}
                        </li>
                        <li class="inline-flex items-center gap-2">
                            <span aria-hidden="true" class="size-3 rounded-[3px] bg-red-100/80"></span> {{ __('Terisi') }}
                        </li>
                        <li class="inline-flex items-center gap-2">
                            <span aria-hidden="true" class="text-villa-muted/50">01</span> {{ __('Lewat') }}
                        </li>
                    </ul>
                @else
                    <p class="mt-4 text-villa-muted">{{ __('Jadwal kamar belum tersedia.') }}</p>
                @endif
            </div>
        </section>

        <section id="destinasi" aria-labelledby="destinasi-title" class="flex min-w-0 flex-col">
            <p class="villa-eyebrow">{{ __('Destinasi wisata') }}</p>
            <div class="flex flex-wrap items-baseline justify-between gap-3">
                <h2 id="destinasi-title" class="villa-section-title">{{ __('Sekitar villa') }}</h2>
                <a href="{{ route('destinations.index') }}" class="villa-link min-h-11 text-sm font-semibold text-villa-accent">
                    {{ __('Lihat semua') }} <x-icon name="arrow-right" class="size-4" />
                </a>
            </div>
            <div class="mt-7 grid gap-6 sm:grid-cols-3 sm:gap-4">
                @forelse ($destinations as $destination)
                    <x-destination-card :destination="$destination" />
                @empty
                    <p class="col-span-full text-villa-muted">{{ __('Belum ada destinasi untuk ditampilkan.') }}</p>
                @endforelse
            </div>
        </section>
    </div>

    @if ($reviews->isNotEmpty())
        <section aria-labelledby="reviews-title" class="border-t border-villa-line bg-villa-card">
            <div class="villa-wrap py-14 lg:py-20">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="villa-eyebrow">{{ __('Ulasan') }}</p>
                        <h2 id="reviews-title" class="villa-section-title">{{ __('Pengalaman tamu') }}</h2>
                    </div>
                    <div class="flex items-center gap-3 text-sm text-villa-muted">
                        <x-rating-stars :rating="round($reviewSummary->average)" />
                        <p class="tabular-nums">
                            <strong class="font-semibold text-villa-dark">{{ number_format($reviewSummary->average, 1, app()->getLocale() === 'id' ? ',' : '.', '') }}/5</strong>
                            · {{ $reviewSummary->total }} {{ __('ulasan') }}
                        </p>
                    </div>
                </div>
                <div class="mt-8 grid gap-8 md:grid-cols-3 lg:gap-10">
                    @foreach ($reviews as $review)
                        <figure class="flex min-w-0 flex-col border-t border-villa-line pt-6 wrap-anywhere">
                            <x-rating-stars :rating="$review['rating']" />
                            <blockquote class="mt-4 whitespace-pre-line text-base leading-relaxed text-villa-ink">{{ $review['comment'] }}</blockquote>
                            <figcaption class="mt-auto flex items-baseline justify-between gap-3 pt-5 text-sm text-villa-muted">
                                <strong class="font-semibold text-villa-dark">{{ $review['author'] }}</strong>
                                <span class="shrink-0 tabular-nums">{{ $review['month'] }}</span>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section aria-labelledby="booking-title" class="bg-villa-tint">
        <div class="villa-wrap flex flex-col justify-between gap-6 py-10 sm:flex-row sm:items-center lg:py-14">
            <div>
                <h2 id="booking-title" class="villa-serif text-3xl tracking-tight text-villa-dark sm:text-4xl">{{ __('Sudah punya tanggal menginap?') }}</h2>
                <p class="mt-2 text-base leading-relaxed text-villa-ink">{{ __('Periksa tanggal kosong lalu ajukan reservasi online. Tim kami akan meninjau dan mengonfirmasi jadwal menginap Anda.') }}</p>
            </div>
            <a href="#cek-tanggal"
                class="inline-flex min-h-12 shrink-0 items-center justify-center gap-3 rounded-xl bg-villa-accent px-6 font-semibold text-white transition hover:bg-villa-dark motion-safe:active:scale-[0.98]">
                <x-icon name="calendar" /> {{ __('Cek ketersediaan') }}
            </a>
        </div>
    </section>
</x-layouts.public-site>