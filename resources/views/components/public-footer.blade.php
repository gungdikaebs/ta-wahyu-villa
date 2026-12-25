<footer class="bg-villa-dark text-villa-cream">
    <div
        class="villa-wrap grid gap-6 py-8 text-sm sm:grid-cols-2 sm:gap-8 sm:py-10 lg:grid-cols-[1fr_1fr_1.25fr]">
        <a href="{{ route('home') }}" class="villa-serif flex min-h-11 w-fit items-center self-start text-xl leading-tight font-bold">Wahyu Villa
            Canggu</a>
        <div>
            <h2 class="mb-1 flex min-h-11 items-center font-semibold">{{ __('Alamat') }}</h2>
            <address class="leading-relaxed text-villa-line not-italic">Jl. Raya Padonan, Gg.
                Strawberry<br>Tibubeneng, Badung, Bali</address>
        </div>
        <nav aria-label="Navigasi footer" class="grid grid-cols-2 justify-items-start text-villa-line sm:col-span-2 lg:col-auto">
            <h2 class="col-span-2 flex min-h-11 items-center font-semibold text-villa-cream">{{ __('Navigasi') }}</h2>
            <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center hover:underline">{{ __('Beranda') }}</a>
            <a href="{{ route('home') }}#tentang-villa" class="inline-flex min-h-11 items-center hover:underline">{{ __('Tentang villa') }}</a>
            <a href="{{ route('villas.index') }}" class="inline-flex min-h-11 items-center hover:underline">{{ __('Kamar') }}</a>
            <a href="{{ route('destinations.index') }}" class="inline-flex min-h-11 items-center hover:underline">{{ __('Destinasi wisata') }}</a>
            <a href="{{ route('availability.index') }}" class="inline-flex min-h-11 items-center hover:underline">{{ __('Kalender') }}</a>
        </nav>
    </div>
    <div class="villa-wrap border-t border-white/25 py-3 text-center text-xs text-villa-cream">
        © {{ now()->year }} Wahyu Villa Canggu
    </div>
</footer>
