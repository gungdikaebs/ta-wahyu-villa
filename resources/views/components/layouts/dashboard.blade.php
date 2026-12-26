@php
    $currentUser = auth()->user();
    $pageTitle = $title ?? config('app.name', 'Wahyu Villa Canggu');
    $initials = collect(explode(' ', trim($currentUser->name)))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    $panelSubtitle = match (true) {
        $currentUser->isAdmin() => 'Panel admin',
        $currentUser->isOwner() => 'Panel pemilik',
        default => 'Akun tamu',
    };

    if ($currentUser->isAdmin()) {
        $primaryGroups = [
            [
                'heading' => 'Operasional villa',
                'items' => [
                    [
                        'label' => 'Dashboard',
                        'href' => route('admin.dashboard'),
                        'icon' => 'dashboard',
                        'active' => request()->routeIs('admin.dashboard'),
                    ],
                    [
                        'label' => 'Kelola kamar',
                        'href' => route('admin.villa-units.index'),
                        'icon' => 'building',
                        'active' => request()->routeIs('admin.villa-units.*'),
                    ],
                    [
                        'label' => 'Destinasi wisata',
                        'href' => route('admin.destinations.index'),
                        'icon' => 'pin',
                        'active' => request()->routeIs('admin.destinations.*'),
                    ],
                    [
                        'label' => 'Kelola reservasi',
                        'href' => route('admin.reservations.index'),
                        'icon' => 'clipboard',
                        'active' => request()->routeIs('admin.reservations.*'),
                    ],
                    [
                        'label' => 'Ulasan dan masukan',
                        'href' => route('admin.reviews.index'),
                        'icon' => 'clipboard',
                        'active' => request()->routeIs('admin.reviews.*'),
                    ],
                    [
                        'label' => 'Laporan',
                        'href' => route('admin.reports.reservations'),
                        'icon' => 'clipboard',
                        'active' => request()->routeIs('admin.reports.*'),
                    ],
                    [
                        'label' => 'Pembayaran',
                        'href' => route('admin.payments.index'),
                        'icon' => 'clipboard',
                        'active' => request()->routeIs('admin.payments.*'),
                    ],
                    [
                        'label' => 'Kalender reservasi',
                        'href' => route('admin.schedule'),
                        'icon' => 'calendar',
                        'active' => request()->routeIs('admin.schedule'),
                    ],
                    [
                        'label' => 'Kelola pelanggan',
                        'href' => route('admin.customers.index'),
                        'icon' => 'users',
                        'active' => request()->routeIs('admin.customers.*'),
                    ],
                ],
            ],
        ];
    } elseif ($currentUser->isOwner()) {
        $primaryGroups = [
            [
                'heading' => 'Pemantauan villa',
                'items' => [
                    [
                        'label' => 'Dashboard',
                        'href' => route('owner.dashboard'),
                        'icon' => 'dashboard',
                        'active' => request()->routeIs('owner.dashboard'),
                    ],
                    [
                        'label' => 'Ulasan dan masukan',
                        'href' => route('owner.reviews.index'),
                        'icon' => 'clipboard',
                        'active' => request()->routeIs('owner.reviews.*'),
                    ],
                    [
                        'label' => 'Laporan',
                        'href' => route('owner.reports.reservations'),
                        'icon' => 'clipboard',
                        'active' => request()->routeIs('owner.reports.*'),
                    ],
                    [
                        'label' => 'Pembayaran',
                        'href' => route('owner.payments.index'),
                        'icon' => 'clipboard',
                        'active' => request()->routeIs('owner.payments.*'),
                    ],
                    [
                        'label' => 'Jadwal villa',
                        'href' => route('owner.schedule'),
                        'icon' => 'calendar',
                        'active' => request()->routeIs('owner.schedule'),
                    ],
                ],
            ],
        ];
    } else {
        $primaryGroups = [
            [
                'heading' => 'Akun saya',
                'items' => [
                    [
                        'label' => 'Dashboard',
                        'href' => route('dashboard'),
                        'icon' => 'dashboard',
                        'active' => request()->routeIs('dashboard'),
                    ],
                    [
                        'label' => 'Reservasi saya',
                        'href' => route('reservations.index'),
                        'icon' => 'clipboard',
                        'active' => request()->routeIs('reservations.index', 'reservations.show'),
                    ],
                    [
                        'label' => 'Ajukan reservasi',
                        'href' => route('reservations.create'),
                        'icon' => 'plus',
                        'active' => request()->routeIs('reservations.create'),
                    ],
                ],
            ],
        ];
    }

    $sidebarGroups = $primaryGroups;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffffff">
    <x-favicon />

    <title>{{ __($pageTitle) }} — {{ config('app.name', 'Wahyu Villa Canggu') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="villa-site villa-dashboard min-h-screen bg-villa-cream text-villa-ink antialiased">
    <a href="#dashboard-main" class="villa-skip-link">{{ __('Lewati ke konten utama') }}</a>

    <div data-dashboard-backdrop class="fixed inset-0 z-30 hidden bg-black/35 lg:hidden"></div>

    <aside id="dashboard-sidebar" data-dashboard-sidebar
        class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-villa-line bg-villa-card transition-transform duration-200 ease-out lg:translate-x-0">
        <div class="flex h-16 shrink-0 items-center justify-between border-b border-villa-line px-4">
            <a href="{{ route($currentUser->role->dashboardRouteName()) }}" class="flex min-h-11 items-center gap-3">
                <span
                    class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-villa-accent text-[13px] font-bold text-villa-accent-ink">
                    WV
                </span>
                <span class="flex flex-col leading-tight">
                    <span class="text-[15px] font-semibold tracking-tight text-villa-ink">Wahyu Villa</span>
                    <span class="text-[13px] font-medium text-villa-muted">{{ __($panelSubtitle) }}</span>
                </span>
            </a>

            <button type="button" data-dashboard-close aria-label="{{ __('Tutup menu navigasi') }}"
                class="inline-flex size-11 cursor-pointer items-center justify-center rounded-lg text-villa-muted transition hover:bg-villa-tint hover:text-villa-ink lg:hidden">
                <x-icon name="close" class="size-5" />
            </button>
        </div>

        <nav aria-label="{{ __('Navigasi dashboard') }}" class="flex-1 space-y-6 overflow-y-auto px-3 py-5">
            @foreach ($sidebarGroups as $group)
                <div>
                    <p class="px-3 text-[13px] font-medium text-villa-muted">
                        {{ __($group['heading']) }}
                    </p>
                    <ul class="mt-2 space-y-1">
                        @foreach ($group['items'] as $item)
                            <li>
                                <a href="{{ $item['href'] }}" @if ($item['active']) aria-current="page" @endif
                                    class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-[15px] transition-colors {{ $item['active'] ? 'bg-villa-tint font-semibold text-villa-accent' : 'font-medium text-villa-ink/80 hover:bg-villa-tint/70 hover:text-villa-ink' }}">
                                    <x-icon :name="$item['icon']"
                                        class="size-4.5 shrink-0 {{ $item['active'] ? 'text-villa-accent' : 'text-villa-muted' }}" />
                                    <span class="truncate">{{ __($item['label']) }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>

        <div class="shrink-0 border-t border-villa-line bg-villa-card p-4">
            <a href="{{ route('profile.edit') }}" @if (request()->routeIs('profile.*')) aria-current="page" @endif
                class="flex min-h-11 items-center gap-3 rounded-lg p-1.5 -m-1.5 transition-colors hover:bg-villa-tint aria-[current]:bg-villa-tint">
                @if ($currentUser->photoUrl() !== null)
                    <img src="{{ $currentUser->photoUrl() }}" alt="{{ $currentUser->name }}"
                        class="size-9 shrink-0 rounded-full border border-villa-line object-cover">
                @else
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-full bg-villa-tint text-[13px] font-semibold text-villa-accent">
                        {{ $initials !== '' ? $initials : 'U' }}
                    </span>
                @endif
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-villa-ink">{{ $currentUser->name }}</p>
                    <p class="truncate text-[13px] text-villa-muted">{{ $currentUser->email }}</p>
                </div>
            </a>

            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button type="submit" class="villa-btn-secondary w-full">
                    <x-icon name="logout" class="size-4 text-villa-muted" />
                    <span>{{ __('Keluar akun') }}</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="flex min-h-screen flex-col lg:pl-64">
        <header
            class="sticky top-0 z-20 border-b border-villa-line bg-villa-card">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    <button type="button" data-dashboard-open aria-controls="dashboard-sidebar" aria-expanded="false"
                        aria-label="{{ __('Buka menu navigasi') }}"
                        class="inline-flex size-11 cursor-pointer items-center justify-center rounded-lg border border-villa-line bg-villa-card text-villa-ink transition hover:bg-villa-tint lg:hidden">
                        <x-icon name="menu" class="size-5" />
                    </button>

                    <div class="flex min-w-0 items-center gap-2 text-sm">
                        <span class="hidden font-medium text-villa-muted sm:inline">{{ __($panelSubtitle) }}</span>
                        <span aria-hidden="true" class="hidden text-villa-line sm:inline">/</span>
                        <span class="truncate font-semibold text-villa-ink">{{ __($pageTitle) }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-1 sm:gap-3">
                    @if ($currentUser->isUser())
                        <x-language-switch />
                    @endif
                    <a href="{{ route('notifications.index') }}" data-unread-count="{{ $unreadCount }}"
                        aria-label="{{ __('Notifikasi') }}, {{ $unreadCount }} {{ __('belum dibaca') }}"
                        @if (request()->routeIs('notifications.*')) aria-current="page" @endif
                        class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-villa-line px-3 text-sm font-medium text-villa-ink hover:bg-villa-tint">
                        <x-icon name="bell" class="size-5 text-villa-muted" />
                        <span class="rounded-md bg-villa-tint px-1.5 py-0.5 text-xs font-semibold text-villa-accent">{{ $unreadCount }}</span>
                    </a>
                    <div class="hidden sm:block">
                        <a href="{{ route('home') }}" class="villa-btn-secondary">
                            <x-icon name="globe" class="size-4 text-villa-muted" />
                            <span>{{ __('Lihat situs') }}</span>
                        </a>
                    </div>

                    <a href="{{ route('profile.edit') }}" @if (request()->routeIs('profile.*')) aria-current="page" @endif
                        aria-label="{{ __('Profil saya') }}"
                        title="{{ $currentUser->name }} — {{ __($currentUser->role->label()) }}"
                        class="inline-flex size-9 shrink-0 items-center justify-center overflow-hidden rounded-full border border-villa-line bg-villa-tint text-xs font-semibold text-villa-accent transition-colors hover:border-villa-accent aria-[current]:border-villa-accent aria-[current]:ring-2 aria-[current]:ring-villa-accent/30">
                        @if ($currentUser->photoUrl() !== null)
                            <img src="{{ $currentUser->photoUrl() }}" alt="" class="size-full object-cover">
                        @else
                            <span aria-hidden="true">{{ $initials !== '' ? $initials : 'U' }}</span>
                        @endif
                    </a>
                </div>
            </div>
        </header>

        <main id="dashboard-main" tabindex="-1" class="flex-1 py-8 lg:py-10">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                {{ $slot }}
            </div>
        </main>
    </div>
</body>

</html>
