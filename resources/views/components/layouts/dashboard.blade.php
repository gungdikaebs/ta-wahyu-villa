<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name', 'Tugas Akhir Booking') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="villa-site villa-dashboard min-h-screen bg-villa-cream text-villa-ink antialiased">
    <nav class="border-b border-villa-line bg-villa-card">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-6">
                <a href="{{ route('home') }}" class="flex items-center gap-2 text-base font-bold text-villa-ink">
                    <span
                        class="flex h-8 w-8 items-center justify-center rounded-lg bg-villa-accent text-xs font-semibold text-villa-accent-ink">
                        TB
                    </span>
                    <span>{{ config('app.name', 'Tugas Akhir Booking') }}</span>
                </a>

                <div class="hidden items-center gap-4 sm:flex">
                    <a href="{{ route('dashboard') }}"
                        class="rounded-md px-3 py-1.5 text-sm font-medium {{ request()->routeIs('dashboard') ? 'bg-villa-tint text-villa-accent' : 'text-villa-muted hover:text-villa-ink' }}">
                        Dashboard
                    </a>

                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}"
                            class="rounded-md px-3 py-1.5 text-sm font-medium {{ request()->routeIs('admin.*') ? 'bg-villa-tint text-villa-accent' : 'text-villa-muted hover:text-villa-ink' }}">
                            Admin Panel
                        </a>
                    @elseif (auth()->user()->isOwner())
                        <a href="{{ route('owner.dashboard') }}"
                            class="rounded-md px-3 py-1.5 text-sm font-medium {{ request()->routeIs('owner.*') ? 'bg-villa-tint text-villa-accent' : 'text-villa-muted hover:text-villa-ink' }}">
                            Panel Pemilik
                        </a>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="hidden items-center gap-2 text-sm sm:flex">
                    <span class="font-medium text-villa-ink">{{ auth()->user()->name }}</span>
                    <span class="rounded-full bg-villa-tint px-2.5 py-0.5 text-xs font-medium text-villa-ink">
                        {{ auth()->user()->role->label() }}
                    </span>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="cursor-pointer rounded-lg border border-villa-line px-3 py-1.5 text-sm font-medium text-villa-ink transition hover:bg-villa-tint">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </nav>

    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        {{ $slot }}
    </main>
</body>

</html>