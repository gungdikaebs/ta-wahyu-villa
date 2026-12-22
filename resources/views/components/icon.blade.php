@props(['name'])

<svg aria-hidden="true" {{ $attributes->class(['size-5 shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
    @switch($name)
        @case('pin')
            <path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z" />
            <circle cx="12" cy="10" r="2.5" />
            @break
        @case('bed')
            <path d="M3 18v-5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v5M3 16h18M5 11V6a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v5M8 11V9h3v2m2 0V9h3v2" />
            @break
        @case('calendar')
            <rect x="3" y="5" width="18" height="16" rx="2" />
            <path d="M7 3v4m10-4v4M3 10h18m-13 5 2 2 5-5" />
            @break
        @case('guest')
            <circle cx="12" cy="8" r="4" fill="currentColor" />
            <path d="M4 21c0-5 3-8 8-8s8 3 8 8Z" fill="currentColor" />
            @break
        @case('bell')
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 20a2 2 0 0 0 4 0" />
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
        @case('dashboard')
            <rect x="3" y="3" width="7.5" height="8.5" rx="1.5" />
            <rect x="13.5" y="3" width="7.5" height="5.5" rx="1.5" />
            <rect x="13.5" y="11.5" width="7.5" height="9.5" rx="1.5" />
            <rect x="3" y="14.5" width="7.5" height="6.5" rx="1.5" />
            @break
        @case('building')
            <path d="M4 21V5a2 2 0 0 1 2-2h7a2 2 0 0 1 2 2v16" />
            <path d="M15 10h3a2 2 0 0 1 2 2v9" />
            <path d="M2 21h20M8 7h3m-3 4h3m-3 4h3" />
            @break
        @case('users')
            <circle cx="9" cy="8" r="3.5" />
            <path d="M3 20c0-3.5 2.7-5.5 6-5.5s6 2 6 5.5" />
            <circle cx="16.5" cy="9" r="2.5" />
            <path d="M17.5 14.8c2 .5 3.5 2 3.5 5.2" />
            @break
        @case('globe')
            <circle cx="12" cy="12" r="9" />
            <path d="M3.6 9h16.8M3.6 15h16.8" />
            <path d="M12 3a13.5 13.5 0 0 1 0 18 13.5 13.5 0 0 1 0-18Z" />
            @break
        @case('logout')
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
            <path d="M16 17l5-5-5-5M21 12H9" />
            @break
        @case('plus')
            <path d="M12 5v14M5 12h14" />
            @break
        @case('clipboard')
            <rect x="5" y="4" width="14" height="17" rx="2" />
            <path d="M9 4.5h6a1 1 0 0 0-1-1.5h-4a1 1 0 0 0-1 1.5ZM9 10h6M9 14h6" />
            @break
        @case('arrow-right')
            <path d="M5 12h14m-6-6 6 6-6 6" />
            @break
    @endswitch
</svg>
