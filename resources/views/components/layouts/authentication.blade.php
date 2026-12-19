@props(['title'])

<!DOCTYPE html>
<html lang="id" data-type="place">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $title }} di website Wahyu Villa Canggu.">
    <meta name="page-type" content="place">
    <meta name="site-kind" content="other">
    <meta name="page-kind" content="place">
    <meta name="theme-color" content="#f8f2e9">
    <x-favicon />
    <title>{{ $title }} | Wahyu Villa Canggu</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="villa-site villa-auth flex min-h-screen flex-col bg-villa-cream text-villa-ink antialiased">
    <header class="nav border-b border-villa-line bg-villa-card">
        <a href="#form-akun"
            class="sr-only z-20 rounded-lg bg-villa-card px-4 py-3 text-sm font-semibold focus:not-sr-only focus:fixed focus:top-3 focus:left-3">
            Lewati ke formulir akun
        </a>

        <nav aria-label="Navigasi akun"
            class="wrap flex min-h-16 flex-wrap items-center justify-between gap-x-4 gap-y-1 py-2.5">
            <a href="{{ route('home') }}"
                class="villa-serif inline-flex min-h-11 items-center text-[1.2rem] leading-tight font-bold tracking-tight sm:text-[1.6rem]">
                Wahyu Villa Canggu
            </a>
            <a href="{{ route('home') }}"
                class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-villa-accent underline-offset-4 hover:underline">
                <span aria-hidden="true">←</span> Beranda
            </a>
        </nav>
    </header>

    <main id="form-akun" class="flex grow" tabindex="-1">
        <section aria-labelledby="auth-title" class="hero flex min-w-0 grow py-8 sm:py-12 lg:py-9">
            <div class="wrap grid items-start gap-10 lg:grid-cols-[1.1fr_0.9fr] lg:items-center lg:gap-16 xl:gap-20">
                <div class="mx-auto w-full max-w-[27rem] lg:col-start-2 lg:row-start-1" data-enter="copy">
                    {{ $slot }}
                </div>

                <div class="relative hidden min-h-[500px] self-stretch overflow-hidden rounded-2xl bg-villa-line lg:col-start-1 lg:row-start-1 lg:block"
                    data-enter="media">
                    <img src="{{ asset('images/canggu-courtyard-preview.webp') }}" alt=""
                        class="absolute inset-0 size-full object-cover object-[65%_center]" loading="lazy">
                </div>
            </div>
        </section>
    </main>
</body>

</html>