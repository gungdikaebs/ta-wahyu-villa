<x-layouts.public-site title="Wahyu Villa Canggu">
    <section aria-labelledby="villa-title" class="relative isolate overflow-hidden bg-villa-dark text-white">
        <img src="{{ asset('images/canggu-courtyard-preview.webp') }}" alt=""
            class="absolute inset-0 -z-20 size-full object-cover object-[58%_57%]" fetchpriority="high">
        <div aria-hidden="true" class="absolute inset-0 -z-10 bg-linear-to-r from-[#392414]/85 via-[#49311d]/45 to-transparent"></div>

        <div class="villa-wrap flex min-h-[430px] flex-col justify-between gap-8 pt-10 pb-5 sm:min-h-[520px] sm:pt-12 lg:min-h-[max(580px,65svh)] lg:pt-[clamp(4rem,8vh,7rem)] lg:pb-7">
            <div class="max-w-[34rem]" data-enter="copy">
                <h1 id="villa-title" class="villa-serif text-[clamp(2.5rem,4.5vw,4.2rem)] leading-[1.02] font-bold tracking-tight">
                    Experience Your<br class="hidden sm:block"> Stay in Canggu
                </h1>
                <p class="mt-5 max-w-[40ch] text-base leading-relaxed text-[#fff5e9] lg:text-lg">
                    Nikmati kenyamanan menginap di Wahyu Villa Canggu, villa privat dengan fasilitas lengkap dan suasana khas Bali yang tenang.
                </p>
                <div class="mt-6 flex flex-wrap gap-4">
                    <a href="#pilihan-unit" class="inline-flex min-h-11 items-center gap-2 rounded-full border border-white/80 bg-villa-accent/70 px-5 text-sm font-semibold hover:bg-villa-accent">
                        Explore Villa <span aria-hidden="true">→</span>
                    </a>
                    <a href="#cek-tanggal" class="inline-flex min-h-11 items-center gap-2 rounded-full border border-white/80 bg-villa-accent/70 px-5 text-sm font-semibold hover:bg-villa-accent">
                        <x-icon name="calendar" /> Book Now
                    </a>
                </div>
            </div>

            <form id="cek-tanggal" method="GET" action="{{ route('availability.index') }}"
                class="mx-auto grid w-full max-w-[62rem] scroll-mt-4 items-center gap-3 rounded-2xl bg-white p-4 text-villa-ink shadow-lg sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto] lg:gap-4">
                @foreach (['check_in' => 'Check In', 'check_out' => 'Check Out'] as $field => $label)
                    <div class="flex min-w-0 items-center gap-3 lg:border-r lg:border-villa-line lg:pr-4">
                        <x-icon name="calendar" class="text-villa-accent" />
                        <div class="min-w-0 flex-1">
                            <label for="home-{{ $field }}" class="block text-xs font-bold">{{ $label }}</label>
                            <input id="home-{{ $field }}" name="{{ $field }}" type="date" min="{{ today(config('app.villa_timezone'))->toDateString() }}" required
                                class="min-h-9 w-full min-w-0 bg-white text-sm text-villa-ink">
                        </div>
                    </div>
                @endforeach
                <div class="flex min-w-0 items-center gap-3 lg:border-r lg:border-villa-line lg:pr-4">
                    <x-icon name="guest" class="text-villa-accent" />
                    <div class="min-w-0 flex-1">
                        <label for="home-guests" class="block text-xs font-bold">Tamu</label>
                        <select id="home-guests" name="guests" class="min-h-9 w-full bg-white text-sm text-villa-ink">
                            @for ($count = 1; $count <= 20; $count++)
                                <option value="{{ $count }}" @selected($count === 2)>{{ $count }} Tamu</option>
                            @endfor
                        </select>
                    </div>
                </div>
                <button type="submit" class="inline-flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-xl bg-villa-accent px-5 text-sm font-semibold text-white hover:bg-villa-dark">
                    <x-icon name="search" /> Cek Ketersediaan
                </button>
            </form>
        </div>
        <span class="absolute top-3 right-3 rounded bg-villa-dark/80 px-2 py-1 text-xs">Ilustrasi villa</span>
    </section>

    <div class="villa-wrap flex flex-col gap-10 py-10 sm:gap-14 sm:py-14 lg:gap-16 lg:py-16">
        <section id="tentang-villa" aria-labelledby="tentang-title" class="grid scroll-mt-6 items-center gap-6 md:grid-cols-[0.8fr_1.2fr] lg:gap-10">
            <img src="{{ asset('images/canggu-preview.webp') }}" alt="Ilustrasi suasana paviliun tropis"
                class="aspect-[1.8] w-full rounded-xl object-cover" loading="lazy">
            <div>
                <p class="text-xs font-semibold text-villa-accent">Tentang Kami</p>
                <h2 id="tentang-title" class="villa-serif mt-1 text-2xl font-bold text-villa-dark sm:text-3xl">Wahyu Villa Canggu</h2>
                <p class="mt-2 max-w-[62ch] text-sm leading-relaxed text-villa-muted">
                    Wahyu Villa Canggu berada di Tibubeneng, Bali. Dua unit villa dapat dipesan terpisah atau sekaligus sesuai ketersediaan tanggal menginap.
                </p>
                <div class="mt-3 flex flex-wrap gap-2 text-xs font-semibold text-villa-accent">
                    <span class="rounded-lg border border-villa-line px-3 py-2">2 unit villa</span>
                    <span class="rounded-lg border border-villa-line px-3 py-2">Tibubeneng, Bali</span>
                </div>
                <a href="{{ route('villas.index') }}" class="mt-2 inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-villa-accent hover:underline">
                    Lihat Detail Villa <span aria-hidden="true">→</span>
                </a>
            </div>
        </section>

        <section id="pilihan-unit" aria-labelledby="units-title" class="scroll-mt-6">
            <h2 id="units-title" class="villa-section-title">Pilihan Unit</h2>
            <p class="mt-1 text-sm text-villa-muted">Temukan unit sesuai kebutuhan menginap Anda.</p>
            <div class="mt-5 grid gap-5 md:grid-cols-2 lg:gap-6">
                @forelse ($units as $unit)
                    <x-villa-unit-card :unit="$unit" :summary="true" />
                @empty
                    <p class="text-sm text-villa-muted">Informasi unit belum tersedia.</p>
                @endforelse
            </div>
        </section>

        <div class="grid gap-10 lg:grid-cols-[0.85fr_1.15fr] lg:gap-8">
            <section aria-labelledby="home-calendar-title">
                <h2 id="home-calendar-title" class="villa-section-title">Cek Ketersediaan</h2>
                <p class="mt-1 text-sm text-villa-muted">Lihat jadwal unit berdasarkan tanggal menginap.</p>
                <div class="mt-5 rounded-xl border border-villa-line bg-villa-card p-4 sm:p-5">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-bold">{{ $monthLabel }}</h3>
                        <a href="{{ route('availability.index') }}" class="text-xs font-semibold text-villa-accent hover:underline">Buka kalender →</a>
                    </div>
                    @if ($units->isNotEmpty())
                        <p class="mt-2 text-xs text-villa-muted">Pratinjau {{ $units->first()->name }}</p>
                        <div class="mt-2 grid grid-cols-7 gap-1 text-center text-xs">
                            @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $day)
                                <span class="font-semibold text-villa-muted">{{ $day }}</span>
                            @endforeach
                            @foreach ($calendar[$units->first()->id] as $day)
                                @if ($day === null)
                                    <span></span>
                                @else
                                    <span title="{{ ['available' => 'Tersedia', 'occupied' => 'Terisi', 'past' => 'Lewat'][$day['status']] }}"
                                        @class(['rounded py-1.5', 'bg-emerald-100 text-emerald-900' => $day['status'] === 'available', 'bg-red-100 text-red-900' => $day['status'] === 'occupied', 'bg-stone-100 text-stone-600' => $day['status'] === 'past'])>
                                        {{ $day['day'] }}<span class="sr-only"> {{ ['available' => 'Tersedia', 'occupied' => 'Terisi', 'past' => 'Lewat'][$day['status']] }}</span>
                                    </span>
                                @endif
                            @endforeach
                        </div>
                        <p class="mt-3 text-xs text-villa-muted">Hijau tersedia · Merah terisi · Abu-abu lewat</p>
                    @endif
                </div>
            </section>

            <section id="destinasi" aria-labelledby="destinasi-title" class="scroll-mt-6">
                <h2 id="destinasi-title" class="villa-section-title">Destinasi Pantai di Sekitar Canggu</h2>
                <p class="mt-1 text-sm text-villa-muted">Referensi pantai untuk perjalanan Anda.</p>
                <div class="mt-5 grid gap-4 sm:grid-cols-3">
                    @foreach ([
                        ['Pantai Berawa', 'berawa-preview.jpg', 'Pantai untuk menikmati suasana matahari terbenam.'],
                        ['Pantai Canggu', 'canggu-beach-preview.jpg', 'Pesisir dengan ombak dan pemandangan laut.'],
                        ['Pantai Batu Mejan', 'batu-mejan-preview.jpg', 'Dikenal juga sebagai Echo Beach.'],
                    ] as [$name, $image, $description])
                        <article class="overflow-hidden rounded-xl border border-villa-line bg-villa-card">
                            <img src="{{ asset('images/'.$image) }}" alt="Ilustrasi {{ $name }}" loading="lazy" class="aspect-[1.8] w-full object-cover">
                            <div class="p-3">
                                <h3 class="text-sm font-bold">{{ $name }}</h3>
                                <p class="mt-1 text-xs text-villa-muted">Canggu, Bali</p>
                                <p class="mt-2 text-xs leading-relaxed text-villa-muted">{{ $description }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
                <p class="mt-2 text-xs text-villa-muted">Foto destinasi berupa ilustrasi.</p>
            </section>
        </div>
    </div>
</x-layouts.public-site>
