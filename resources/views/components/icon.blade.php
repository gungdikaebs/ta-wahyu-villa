@props(['name'])

<svg aria-hidden="true" {{ $attributes->class(['size-5 shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
    @switch($name)
        @case('calendar')
            <rect x="3" y="5" width="18" height="16" rx="2" />
            <path d="M7 3v4m10-4v4M3 10h18m-13 5 2 2 5-5" />
            @break
        @case('guest')
            <circle cx="12" cy="8" r="4" fill="currentColor" />
            <path d="M4 21c0-5 3-8 8-8s8 3 8 8Z" fill="currentColor" />
            @break
        @case('mail')
            <rect x="3" y="5" width="18" height="14" rx="2" />
            <path d="m4 7 8 6 8-6" />
            @break
        @case('menu')
            <path d="M3 6h18M3 12h18M3 18h18" />
            @break
        @case('close')
            <path d="m6 6 12 12M18 6 6 18" />
            @break
        @case('search')
            <circle cx="10.5" cy="10.5" r="6.5" />
            <path d="m16 16 5 5" />
            @break
    @endswitch
</svg>
