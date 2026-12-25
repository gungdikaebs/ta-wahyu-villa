<x-layouts.public-site title="Destinasi wisata">
    <section class="villa-wrap py-10 sm:py-16">
        <a href="{{ route('home') }}#destinasi" class="villa-link min-h-11 text-sm font-semibold text-villa-accent">← {{ __('Beranda') }}</a>
        <h1 class="villa-serif mt-3 text-4xl font-bold tracking-tight text-villa-dark sm:text-5xl">{{ __('Destinasi wisata') }}</h1>
        <div class="mt-8 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($destinations as $destination)
                <x-destination-card :destination="$destination" />
            @empty
                <p class="col-span-full text-villa-muted">{{ __('Belum ada destinasi untuk ditampilkan.') }}</p>
            @endforelse
        </div>
    </section>
</x-layouts.public-site>
