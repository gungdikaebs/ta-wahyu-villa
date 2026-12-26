@props(['rating', 'max' => 5])

@php
    $value = max(0, min($max, (int) $rating));
@endphp

<span role="img" aria-label="{{ $value }}/{{ $max }}" {{ $attributes->class(['inline-flex items-center gap-0.5 text-villa-accent']) }}>
    @for ($i = 1; $i <= $max; $i++)
        <svg aria-hidden="true" viewBox="0 0 20 20" @class([
            'size-4 shrink-0',
            'fill-current' => $i <= $value,
            'fill-none stroke-current stroke-[1.5] text-villa-line' => $i > $value,
        ])>
            <path d="M10 1.8l2.48 5.02 5.54.81-4.01 3.91.95 5.52L10 14.45l-4.96 2.61.95-5.52-4.01-3.91 5.54-.81L10 1.8z" stroke-linejoin="round" />
        </svg>
    @endfor
</span>
