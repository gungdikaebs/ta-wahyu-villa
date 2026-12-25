@props(['destination'])

@php
    $locale = app()->getLocale() === 'en' ? 'en' : 'id';
    $name = $destination->{'name_'.$locale};
@endphp

<article class="min-w-0 wrap-anywhere">
    <div class="relative aspect-[3/2] overflow-hidden rounded-2xl">
        <img src="{{ $destination->photoUrl() }}" alt="{{ $name }}" loading="lazy"
            class="absolute inset-0 size-full object-cover">
        @if (str_starts_with($destination->photo_path, 'images/'))
            <span class="absolute bottom-2 left-2 rounded-md bg-villa-dark/80 px-2 py-1 text-xs text-white">{{ __('Ilustrasi') }}</span>
        @endif
    </div>
    <h3 class="villa-serif mt-4 text-xl leading-tight font-bold text-villa-dark">{{ $name }}</h3>
    @if ($distance = $destination->distanceLabel())
        <p class="mt-2 flex items-center gap-1 text-sm font-semibold text-villa-accent">
            <x-icon name="pin" class="size-4" /> {{ $distance }}
        </p>
    @endif
    <p class="mt-2 text-sm leading-relaxed text-villa-muted">{{ $destination->{'description_'.$locale} }}</p>
</article>
