<x-layouts.public-site title="Kamar Villa | Wahyu Villa Canggu">
    <section aria-labelledby="catalog-title" class="villa-wrap py-10 sm:py-14 lg:py-16">
        <header class="mb-8 sm:mb-10" data-enter="copy">
            <a href="{{ route('home') }}" class="mb-4 inline-flex items-center gap-2 text-sm font-semibold text-villa-accent underline-offset-4 hover:underline">
                <span aria-hidden="true">←</span> {{ __('Beranda') }}
            </a>
            <h1 id="catalog-title" class="villa-serif text-[clamp(2.75rem,6vw,5rem)] leading-tight font-bold tracking-tight">
                {{ __('Kamar Villa') }}
            </h1>
        </header>

        <div class="grid gap-5 md:grid-cols-2 lg:gap-6" data-enter="media">
            @forelse ($units as $unit)
                <x-villa-unit-card :unit="$unit" />
            @empty
                <p class="text-villa-muted">{{ __('Informasi kamar belum tersedia.') }}</p>
            @endforelse
        </div>
    </section>
</x-layouts.public-site>
