@php
    $photoUrl = $unit->photoUrl();
    $preview = in_array($unit->number, [1, 2], true) ? asset('images/unit-'.$unit->number.'-preview.jpg') : null;
    $imageUrl = $photoUrl ?? $preview;
@endphp

<x-layouts.public-site :title="$unit->name . ' | Wahyu Villa Canggu'">
    <section aria-labelledby="unit-detail-title" class="villa-wrap py-10 sm:py-14 lg:py-16">
        <div class="mb-6">
            <a href="{{ route('villas.index') }}" class="villa-home-link">
                <span aria-hidden="true">←</span> {{ __('Kembali ke daftar kamar') }}
            </a>
        </div>

        <div class="grid items-start gap-8 lg:grid-cols-[1.15fr_0.85fr] lg:gap-12">
            <div class="flex min-w-0 flex-col gap-8" data-enter="media">
                @if ($imageUrl)
                    <div class="overflow-hidden rounded-2xl border border-villa-line bg-villa-tint">
                        <img src="{{ $imageUrl }}"
                            alt="{{ $photoUrl ? 'Foto ' : 'Ilustrasi ' }}{{ $unit->name }}"
                            class="aspect-[16/10] size-full object-cover"
                            fetchpriority="high">
                    </div>
                @endif

                @if ($unit->description)
                    <section aria-labelledby="unit-desc-title" class="border-t border-villa-line pt-6">
                        <h2 id="unit-desc-title" class="villa-serif text-2xl font-bold tracking-tight text-villa-dark">
                            {{ __('Tentang kamar') }}
                        </h2>
                        <p class="mt-3 max-w-[65ch] text-base leading-relaxed whitespace-pre-line text-villa-ink">
                            {{ $unit->description }}
                        </p>
                    </section>
                @endif

                <section aria-labelledby="unit-facilities-title" class="border-t border-villa-line pt-6">
                    <h2 id="unit-facilities-title" class="villa-serif text-2xl font-bold tracking-tight text-villa-dark">
                        {{ __('Fasilitas kamar') }}
                    </h2>
                    @if ($facilitiesList !== [])
                        <ul class="mt-4 grid gap-x-6 gap-y-3 sm:grid-cols-2">
                            @foreach ($facilitiesList as $facility)
                                <li class="flex items-start gap-2.5 text-base leading-relaxed text-villa-ink">
                                    <span aria-hidden="true" class="mt-2 size-1.5 shrink-0 rounded-full bg-villa-accent"></span>
                                    <span>{{ $facility }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-3 text-base text-villa-muted">{{ __('Daftar fasilitas belum tersedia.') }}</p>
                    @endif
                </section>
            </div>

            <aside aria-label="{{ __('Ringkasan dan pemesanan kamar') }}" class="lg:sticky lg:top-24" data-enter="copy">
                <div class="flex flex-col gap-5 rounded-2xl border border-villa-line bg-villa-card p-6 sm:p-7">
                    <div>
                        <p class="text-[13px] font-medium text-villa-muted">Wahyu Villa Canggu</p>
                        <h1 id="unit-detail-title" class="villa-serif mt-1.5 text-3xl leading-tight font-bold tracking-[-0.03em] text-villa-dark sm:text-4xl">
                            {{ $unit->name }}
                        </h1>
                        @if ($unit->capacity !== null)
                            <p class="mt-2 text-sm text-villa-muted">{{ __('Kapasitas') }} {{ $unit->capacity }} {{ __('tamu') }}</p>
                        @endif
                    </div>

                    <div class="border-y border-villa-line py-4">
                        @if ($unit->nightly_rate !== null && $unit->nightly_rate > 0)
                            <p class="text-sm text-villa-muted">
                                <span class="text-2xl font-bold tabular-nums text-villa-accent">Rp{{ number_format($unit->nightly_rate, 0, ',', '.') }}</span>
                                {{ __('/ malam') }}
                            </p>
                        @else
                            <p class="text-sm font-medium text-villa-muted">{{ __('Tarif belum tersedia') }}</p>
                        @endif
                    </div>

                    <div class="flex flex-col gap-3">
                        @if (auth()->guest() || auth()->user()->isUser())
                            <a href="{{ route('reservations.create') }}"
                                class="inline-flex min-h-12 w-full items-center justify-center gap-2.5 rounded-xl bg-villa-accent px-5 text-sm font-semibold text-white transition-colors hover:bg-villa-dark motion-safe:active:scale-[0.98]">
                                <x-icon name="calendar" class="size-4" />
                                <span>{{ __('Pesan kamar') }}</span>
                            </a>
                        @else
                            <a href="{{ route(auth()->user()->isAdmin() ? 'admin.schedule' : 'owner.schedule') }}"
                                class="inline-flex min-h-12 w-full items-center justify-center gap-2.5 rounded-xl bg-villa-accent px-5 text-sm font-semibold text-white transition-colors hover:bg-villa-dark motion-safe:active:scale-[0.98]">
                                <x-icon name="calendar" class="size-4" />
                                <span>{{ __('Lihat jadwal') }}</span>
                            </a>
                        @endif
                        <a href="#jadwal-kamar"
                            class="inline-flex min-h-12 w-full items-center justify-center rounded-xl border border-villa-line bg-white px-5 text-sm font-semibold text-villa-ink transition-colors hover:bg-villa-tint">
                            {{ __('Lihat jadwal kosong') }}
                        </a>
                    </div>
                </div>
            </aside>
        </div>

        <section id="jadwal-kamar" aria-labelledby="unit-calendar-title" class="mt-12 scroll-mt-24 border-t border-villa-line pt-10">
            <div class="flex flex-wrap items-end justify-between gap-4 border-b border-villa-line pb-4">
                <div>
                    <p class="text-[13px] font-medium text-villa-muted">{{ __('Waktu Bali (WITA)') }}</p>
                    <h2 id="unit-calendar-title" class="villa-serif mt-1 text-3xl font-bold tracking-tight text-villa-dark">
                        {{ $monthLabel }}
                    </h2>
                </div>
                <nav aria-label="{{ __('Navigasi bulan') }}" class="flex flex-wrap gap-2">
                    @if ($previousMonth !== null)
                        <a href="{{ route('villas.show', ['villaUnit' => $unit, 'month' => $previousMonth]) }}#jadwal-kamar"
                            class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-villa-line bg-villa-card px-4 text-sm font-medium text-villa-ink transition-colors hover:bg-villa-tint">
                            <span aria-hidden="true">←</span> {{ __('Bulan lalu') }}
                        </a>
                    @endif
                    @if ($nextMonth !== null)
                        <a href="{{ route('villas.show', ['villaUnit' => $unit, 'month' => $nextMonth]) }}#jadwal-kamar"
                            class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-villa-line bg-villa-card px-4 text-sm font-medium text-villa-ink transition-colors hover:bg-villa-tint">
                            {{ __('Bulan berikutnya') }} <span aria-hidden="true">→</span>
                        </a>
                    @endif
                </nav>
            </div>

            <ul aria-label="{{ __('Keterangan status tanggal') }}" class="mt-4 mb-5 flex flex-wrap items-center gap-x-6 gap-y-2 text-[13px] text-villa-muted">
                <li class="inline-flex items-center gap-2">
                    <span aria-hidden="true" class="size-3 rounded-[3px] border border-villa-line bg-villa-card"></span> {{ __('Tersedia') }}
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

            <div class="grid gap-5 md:grid-cols-2 lg:gap-6">
                @foreach ($calendars as $item)
                    <x-unit-availability-calendar :unit="$unit" :days="$item['days']" :month-label="$item['label']" :heading="$item['label']" />
                @endforeach
            </div>
        </section>

        @if ($otherUnits->isNotEmpty())
            <section aria-labelledby="other-units-title" class="mt-12 border-t border-villa-line pt-10">
                <h2 id="other-units-title" class="villa-serif text-2xl font-bold tracking-tight text-villa-dark">
                    {{ __('Kamar lainnya') }}
                </h2>
                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    @foreach ($otherUnits as $other)
                        <a href="{{ route('villas.show', $other) }}"
                            class="group flex items-center justify-between gap-4 rounded-2xl border border-villa-line bg-villa-card p-5 transition-colors hover:border-villa-accent/60 hover:bg-white">
                            <div>
                                <p class="text-lg font-bold text-villa-dark transition-colors group-hover:text-villa-accent">{{ $other->name }}</p>
                                <p class="mt-1 text-sm tabular-nums text-villa-muted">
                                    {{ $other->capacity !== null ? __('Kapasitas').' '.$other->capacity.' '.__('tamu') : '' }}
                                    @if ($other->capacity !== null && $other->nightly_rate !== null)
                                        ·
                                    @endif
                                    {{ $other->nightly_rate !== null ? 'Rp'.number_format($other->nightly_rate, 0, ',', '.').' '.__('/ malam') : '' }}
                                </p>
                            </div>
                            <x-icon name="arrow-right" class="size-5 shrink-0 text-villa-accent motion-safe:transition-transform motion-safe:group-hover:translate-x-1" />
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </section>
</x-layouts.public-site>
