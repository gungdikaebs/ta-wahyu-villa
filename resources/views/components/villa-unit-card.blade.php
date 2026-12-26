@props(['unit', 'summary' => false])

@php
    $photoUrl = $unit->photoUrl();
    $preview = $summary && in_array($unit->number, [1, 2], true) ? asset('images/unit-'.$unit->number.'-preview.jpg') : null;
    $imageUrl = $photoUrl ?? $preview;
@endphp

<article id="unit-{{ $unit->id }}" @class([
    'group relative flex min-w-0 cursor-pointer scroll-mt-6 flex-col overflow-hidden rounded-2xl border border-villa-line transition-colors hover:border-villa-accent/60 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-villa-accent target:ring-2 target:ring-villa-accent motion-safe:transition-transform motion-safe:hover:-translate-y-0.5',
    'bg-white' => $summary,
    'bg-villa-card' => ! $summary,
])>
    @if ($imageUrl)
        <div @class(['relative overflow-hidden', 'aspect-[2/1]' => $summary, 'aspect-[8/5]' => ! $summary])>
            <img src="{{ $imageUrl }}" alt="{{ $photoUrl ? 'Foto ' : 'Ilustrasi ' }}{{ $unit->name }}"
                class="size-full object-cover motion-safe:transition-transform motion-safe:duration-500 motion-safe:group-hover:scale-[1.03]"
                @if ($summary) width="582" height="291" @endif
                loading="lazy">
            @if ($summary && ! $photoUrl)
                <span class="absolute right-3 bottom-3 rounded-md bg-villa-dark/75 px-2 py-1 text-xs text-white">{{ __('Ilustrasi kamar') }}</span>
            @endif
        </div>
    @endif

    <div @class(['flex grow flex-col items-start gap-2 p-5', 'sm:p-6' => $summary])>
        @if ($summary)
            <h3 class="villa-serif text-3xl leading-tight font-bold tracking-tight wrap-anywhere">
                <a href="{{ route('villas.show', $unit) }}"
                    class="transition-colors after:absolute after:inset-0 after:z-10 group-hover:text-villa-accent focus-visible:outline-none">
                    {{ $unit->name }}
                </a>
            </h3>
        @else
            <h2 class="villa-serif text-[1.75rem] leading-tight font-bold tracking-tight">
                <a href="{{ route('villas.show', $unit) }}"
                    class="transition-colors after:absolute after:inset-0 after:z-10 group-hover:text-villa-accent focus-visible:outline-none">
                    {{ $unit->name }}
                </a>
            </h2>
        @endif

        @if ($unit->capacity !== null)
            <p class="text-sm text-villa-muted">{{ __('Kapasitas') }} {{ $unit->capacity }} {{ __('tamu') }}</p>
        @endif

        @if ($summary && $unit->facilities)
            <p class="line-clamp-2 text-sm leading-relaxed wrap-anywhere text-villa-muted">{{ $unit->facilities }}</p>
        @endif

        @unless ($summary)
            @if ($unit->description)
                <p class="text-base leading-relaxed whitespace-pre-line text-villa-muted">{{ $unit->description }}</p>
            @endif

            @if ($unit->facilities)
                <div class="w-full border-t border-villa-line pt-3">
                    <h3 class="text-sm font-semibold">{{ __('Fasilitas') }}</h3>
                    <p class="mt-1 leading-relaxed whitespace-pre-line text-villa-muted">{{ $unit->facilities }}</p>
                </div>
            @endif
        @endunless

        <div class="mt-auto flex w-full flex-wrap items-center justify-between gap-3 pt-4">
            @if ($unit->nightly_rate !== null)
                <p class="text-sm text-villa-muted">
                    <span class="text-xl font-bold tabular-nums text-villa-accent">Rp{{ number_format($unit->nightly_rate, 0, ',', '.') }}</span>
                    {{ __('/ malam') }}
                </p>
            @else
                <p class="text-sm text-villa-muted">{{ __('Tarif belum tersedia') }}</p>
            @endif

            <span aria-hidden="true" class="inline-flex items-center gap-1.5 text-sm font-semibold text-villa-accent">
                <span>{{ $summary ? __('Lihat detail') : __('Lihat detail dan jadwal') }}</span>
                <x-icon name="arrow-right" class="size-4 motion-safe:transition-transform motion-safe:group-hover:translate-x-1" />
            </span>
        </div>
    </div>
</article>
