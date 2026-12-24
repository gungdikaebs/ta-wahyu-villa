@props(['title'])

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-type="place">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="page-type" content="place">
    <meta name="site-kind" content="other">
    <meta name="page-kind" content="place">
    <meta name="theme-color" content="#f8f2e9">
    <x-favicon />
    <title>{{ __($title) }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="villa-site flex min-h-screen flex-col bg-villa-cream text-villa-ink antialiased">
    <a href="#konten-utama" class="villa-skip-link">{{ __('Lewati navigasi') }}</a>
    <x-public-header />

    <main id="konten-utama" class="grow">
        {{ $slot }}
    </main>

    <x-public-footer />
</body>

</html>