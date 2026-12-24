@props(['title'])

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-type="place">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ __($title) }} di website Wahyu Villa Canggu.">
    <meta name="page-type" content="place">
    <meta name="site-kind" content="other">
    <meta name="page-kind" content="place">
    <meta name="theme-color" content="#f8f2e9">
    <x-favicon />
    <title>{{ __($title) }} | Wahyu Villa Canggu</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="villa-site villa-auth flex min-h-screen flex-col bg-villa-cream text-villa-ink antialiased">
    <header class="nav sticky top-0 z-30 border-b border-villa-line bg-villa-card text-villa-dark">
        <a href="#form-akun"
            class="sr-only z-20 rounded-lg bg-villa-card px-4 py-3 text-sm font-semibold focus:not-sr-only focus:fixed focus:top-3 focus:left-3">
            {{ __('Lewati ke formulir akun') }}
        </a>

        <nav aria-label="{{ __('Navigasi akun') }}"
            class="wrap flex min-h-16 items-center justify-between gap-3 py-2 sm:gap-4">
            <a href="{{ route('home') }}"
                class="villa-serif inline-flex min-h-11 shrink-0 items-center text-[1.2rem] leading-tight font-bold tracking-tight sm:text-[1.6rem]">
                Wahyu Villa Canggu
            </a>

            <div class="flex shrink-0 items-center gap-2.5 sm:gap-4">
                <x-language-switch />
                <span aria-hidden="true" class="hidden h-5 w-px bg-villa-line sm:block"></span>
                <a href="{{ route('home') }}"
                    class="inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center gap-1.5 text-sm font-semibold text-villa-accent underline-offset-4 hover:underline sm:min-w-0">
                    <span aria-hidden="true">←</span>
                    <span class="hidden sm:inline">{{ __('Beranda') }}</span>
                    <span class="sr-only sm:hidden">{{ __('Beranda') }}</span>
                </a>
            </div>
        </nav>
    </header>

    <main id="form-akun" class="flex grow" tabindex="-1">
        <section aria-labelledby="auth-title" class="hero flex min-w-0 grow items-center py-10 sm:py-14 lg:py-12">
            <div class="wrap">
                <div class="mx-auto grid max-w-[66rem] overflow-hidden rounded-2xl border border-villa-line bg-villa-card lg:grid-cols-[1.08fr_0.92fr]" data-enter="media">
                    <div class="group relative hidden min-h-[560px] overflow-hidden bg-villa-tint lg:block">
                        <img src="{{ asset('images/canggu-courtyard-preview.webp') }}" alt="Wahyu Villa Canggu"
                            class="absolute inset-0 size-full object-cover object-[65%_center] motion-safe:transition-transform motion-safe:duration-700 motion-safe:ease-out motion-safe:group-hover:scale-[1.02]" loading="eager">
                    </div>

                    <div class="flex flex-col justify-center p-6 sm:p-10 lg:p-12" data-enter="copy">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </section>
    </main>
</body>

</html>