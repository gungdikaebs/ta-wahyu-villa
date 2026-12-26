@php
    $navigation = [
        ['label' => 'Beranda', 'url' => route('home'), 'active' => request()->routeIs('home')],
        ['label' => 'Villa', 'url' => route('home') . '#tentang-villa', 'active' => false],
        ['label' => 'Kamar', 'url' => route('villas.index'), 'active' => request()->routeIs('villas.index')],
        ['label' => 'Destinasi Wisata', 'url' => route('destinations.index'), 'active' => request()->routeIs('destinations.index')],
        ['label' => 'Kalender', 'url' => route('availability.index'), 'active' => request()->routeIs('availability.index')],
    ];
@endphp

<header class="sticky top-0 z-30 border-b border-villa-line bg-villa-card text-villa-dark">
    <div
        class="villa-wrap flex min-h-16 items-center justify-between gap-4 lg:grid lg:grid-cols-[1fr_auto_1fr] lg:gap-3 lg:py-0">
        <a href="{{ route('home') }}"
            class="villa-serif inline-flex min-h-11 w-fit items-center text-[1.35rem] leading-tight font-bold tracking-tight sm:text-[1.65rem]">
            Wahyu Villa Canggu
        </a>

        <nav data-villa-navigation aria-label="{{ __('Navigasi utama') }}"
            class="hidden min-h-16 items-stretch gap-3 text-sm font-semibold lg:flex xl:gap-6">
            @foreach ($navigation as $item)
                <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif
                    class="relative inline-flex items-center whitespace-nowrap text-villa-ink transition-colors after:absolute after:inset-x-0 after:bottom-2.5 after:h-0.5 after:origin-left after:scale-x-0 after:bg-villa-accent after:transition-transform hover:text-villa-accent hover:after:scale-x-100 aria-[current]:text-villa-accent aria-[current]:after:scale-x-100 motion-reduce:after:transition-none">
                    {{ __($item['label']) }}
                </a>
            @endforeach
        </nav>

        <div class="hidden items-center justify-end gap-2.5 text-sm font-semibold lg:flex">
            <x-language-switch />
            @auth
                <a href="{{ route(auth()->user()->role->dashboardRouteName()) }}"
                    class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-villa-accent px-4 text-white transition-colors hover:bg-villa-dark">
                    <x-icon name="dashboard" class="size-4" /> {{ __('Dashboard') }}
                </a>
                <a href="{{ route('profile.edit') }}" aria-label="{{ __('Profil saya') }}"
                    title="{{ auth()->user()->name }}"
                    class="inline-flex size-9 shrink-0 items-center justify-center overflow-hidden rounded-full border border-villa-line bg-villa-tint text-xs font-semibold text-villa-accent transition-colors hover:border-villa-accent">
                    @if (auth()->user()->photoUrl() !== null)
                        <img src="{{ auth()->user()->photoUrl() }}" alt="" class="size-full object-cover">
                    @else
                        <span aria-hidden="true">{{ collect(explode(' ', trim(auth()->user()->name)))->filter()->take(2)->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: 'U' }}</span>
                    @endif
                </a>
            @else
                <a href="{{ route('login') }}"
                    class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-villa-accent px-4 text-villa-accent transition-colors hover:bg-villa-tint">
                    <x-icon name="guest" class="size-4" /> {{ __('Login') }}
                </a>
                <a href="{{ route('register') }}"
                    class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-villa-accent px-4 text-white transition-colors hover:bg-villa-dark">
                    <x-icon name="mail" class="size-4" /> {{ __('Registrasi') }}
                </a>
            @endauth
        </div>

        <details data-villa-menu class="group lg:hidden">
            <summary aria-label="{{ __('Menu navigasi') }}"
                class="flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-lg border border-villa-line px-3 text-sm font-semibold text-villa-accent [&::-webkit-details-marker]:hidden">
                <x-icon name="menu" class="size-5 group-open:hidden" />
                <x-icon name="close" class="hidden size-5 group-open:block" />

            </summary>
            <div class="absolute inset-x-0 top-full border-b border-villa-line bg-villa-card px-5 py-5 shadow-lg">
                <nav data-villa-navigation aria-label="{{ __('Navigasi seluler') }}"
                    class="mx-auto grid max-w-[75rem] gap-1 text-sm font-semibold">
                    @foreach ($navigation as $item)
                        <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif
                            class="flex min-h-11 items-center rounded-lg px-3 hover:bg-villa-tint aria-[current]:bg-villa-tint aria-[current]:text-villa-accent">
                            {{ __($item['label']) }}
                        </a>
                    @endforeach
                    <div class="mt-2 flex flex-wrap items-center gap-2 border-t border-villa-line pt-3">
                        @auth
                            <a href="{{ route(auth()->user()->role->dashboardRouteName()) }}"
                                class="inline-flex min-h-11 items-center rounded-lg bg-villa-accent px-4 text-white">{{ __('Dashboard') }}</a>
                            <a href="{{ route('profile.edit') }}"
                                class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-villa-line px-4 text-villa-ink hover:bg-villa-tint">{{ __('Profil saya') }}</a>
                        @else
                            <a href="{{ route('login') }}"
                                class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-villa-accent px-4 text-villa-accent"><x-icon
                                    name="guest" class="size-4" /> {{ __('Login') }}</a>
                            <a href="{{ route('register') }}"
                                class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-villa-accent px-4 text-white"><x-icon
                                    name="mail" class="size-4" /> {{ __('Registrasi') }}</a>
                        @endauth
                        <x-language-switch />
                    </div>
                </nav>
            </div>
        </details>
    </div>
</header>