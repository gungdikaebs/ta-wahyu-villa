@props(['unit', 'summary' => false])

@php
    $photoUrl = $unit->photoUrl();
    $preview = $summary && in_array($unit->number, [1, 2], true) ? asset('images/unit-'.$unit->number.'-preview.jpg') : null;
    $imageUrl = $photoUrl ?? $preview;
@endphp

<article id="unit-{{ $unit->id }}" @class([
    'scroll-mt-6 overflow-hidden rounded-2xl border border-villa-line bg-villa-card shadow-[0_4px_16px_#4c2b1610] target:ring-2 target:ring-villa-accent',
    'sm:grid sm:grid-cols-[1fr_1fr]' => $summary && $imageUrl,
])>
    @if ($imageUrl)
        <img src="{{ $imageUrl }}"
            alt="{{ $photoUrl ? 'Foto ' : 'Ilustrasi ' }}{{ $unit->name }}"
            @class([
                'w-full object-cover',
                'aspect-[1.65] sm:h-full sm:min-h-44' => $summary,
                'aspect-[8/5]' => ! $summary,
            ])
            loading="lazy">
    @endif

    <div class="flex flex-col items-start gap-2 p-4 sm:p-5">
        @if ($summary && $imageUrl && ! $photoUrl)
            <p class="text-xs text-villa-muted">Ilustrasi unit</p>
        @endif
        @if ($summary)
            <h3 class="villa-serif text-[1.75rem] leading-tight font-bold tracking-tight">{{ $unit->name }}</h3>
        @else
            <h2 class="villa-serif text-[1.75rem] leading-tight font-bold tracking-tight">{{ $unit->name }}</h2>
        @endif

        @if ($unit->capacity !== null)
            <p class="text-sm text-villa-muted">Kapasitas {{ $unit->capacity }} tamu</p>
        @endif

        @if ($unit->nightly_rate !== null)
            <p class="text-sm text-villa-muted">
                <span class="text-xl font-bold text-villa-accent">Rp{{ number_format($unit->nightly_rate, 0, ',', '.') }}</span>
                / malam
            </p>
        @else
            <p class="text-sm text-villa-muted">Tarif belum tersedia</p>
        @endif

        @if ($summary)
            <a href="{{ route('villas.index') }}#unit-{{ $unit->id }}"
                aria-label="Lihat detail {{ $unit->name }}"
                class="mt-1 rounded-lg bg-villa-accent px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-villa-dark">
                Lihat detail
            </a>
        @else
            @if ($unit->description)
                <p class="text-base leading-relaxed whitespace-pre-line text-villa-muted">{{ $unit->description }}</p>
            @endif

            @if ($unit->facilities)
                <div class="w-full border-t border-villa-line pt-3">
                    <h3 class="text-sm font-semibold">Fasilitas</h3>
                    <p class="mt-1 leading-relaxed whitespace-pre-line text-villa-muted">{{ $unit->facilities }}</p>
                </div>
            @endif
        @endif
    </div>
</article>
