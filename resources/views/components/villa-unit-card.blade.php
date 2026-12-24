@props(['unit', 'summary' => false])

@php
    $photoUrl = $unit->photoUrl();
    $preview = $summary && in_array($unit->number, [1, 2], true) ? asset('images/unit-'.$unit->number.'-preview.jpg') : null;
    $imageUrl = $photoUrl ?? $preview;
@endphp

<article id="unit-{{ $unit->id }}" @class([
    'flex min-w-0 scroll-mt-6 flex-col overflow-hidden rounded-2xl border border-villa-line target:ring-2 target:ring-villa-accent',
    'group bg-white motion-safe:transition-transform motion-safe:hover:-translate-y-0.5' => $summary,
    'bg-villa-card shadow-[0_4px_16px_#4c2b1610]' => ! $summary,
])>
    @if ($imageUrl)
        <div @class(['relative overflow-hidden', 'aspect-[2/1]' => $summary, 'aspect-[8/5]' => ! $summary])>
            <img src="{{ $imageUrl }}" alt="{{ $photoUrl ? 'Foto ' : 'Ilustrasi ' }}{{ $unit->name }}"
                @class(['size-full object-cover', 'motion-safe:transition-transform motion-safe:duration-500 motion-safe:group-hover:scale-[1.03]' => $summary])
                @if ($summary) width="582" height="291" @endif
                loading="lazy">
            @if ($summary && ! $photoUrl)
                <span class="absolute right-3 bottom-3 rounded-md bg-villa-dark/75 px-2 py-1 text-xs text-white">{{ __('Ilustrasi kamar') }}</span>
            @endif
        </div>
    @endif

    <div @class(['flex grow flex-col items-start gap-2 p-5', 'sm:p-6' => $summary])>
        @if ($summary)
            <h3 class="villa-serif text-3xl leading-tight font-bold tracking-tight wrap-anywhere">{{ $unit->name }}</h3>
        @else
            <h2 class="villa-serif text-[1.75rem] leading-tight font-bold tracking-tight">{{ $unit->name }}</h2>
        @endif

        @if ($unit->capacity !== null)
            <p class="text-sm text-villa-muted">{{ __('Kapasitas') }} {{ $unit->capacity }} {{ __('tamu') }}</p>
        @endif

        @if ($summary && $unit->facilities)
            <p class="line-clamp-2 text-sm leading-relaxed wrap-anywhere text-villa-muted">{{ $unit->facilities }}</p>
        @endif

        <div @class(['mt-auto flex w-full flex-col flex-wrap justify-between gap-3 pt-3 sm:flex-row sm:items-center md:flex-col md:items-stretch lg:flex-row lg:items-center' => $summary])>
            @if ($unit->nightly_rate !== null)
                <p class="text-sm text-villa-muted">
                    <span class="text-xl font-bold text-villa-accent">Rp{{ number_format($unit->nightly_rate, 0, ',', '.') }}</span>
                    {{ __('/ malam') }}
                </p>
            @else
                <p class="text-sm text-villa-muted">{{ __('Tarif belum tersedia') }}</p>
            @endif

            @if ($summary)
                <a href="{{ route('villas.index') }}#unit-{{ $unit->id }}" aria-label="{{ __('Lihat detail') }} {{ $unit->name }}"
                    class="inline-flex min-h-12 items-center justify-center gap-3 rounded-xl bg-villa-accent px-5 text-sm font-semibold text-white transition hover:bg-villa-dark motion-safe:active:scale-[0.98]">
                    {{ __('Lihat detail') }} <x-icon name="arrow-right" />
                </a>
            @endif
        </div>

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
    </div>
</article>
