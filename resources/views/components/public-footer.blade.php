<footer class="bg-villa-dark text-villa-cream">
    <div
        class="villa-wrap grid gap-7 py-8 text-sm sm:grid-cols-2 sm:gap-8 sm:py-10 lg:grid-cols-[1.3fr_1.3fr_1fr_1fr]">
        <a href="{{ route('home') }}" class="villa-serif w-fit text-xl leading-tight font-bold">Wahyu Villa
            Canggu</a>
        <div>
            <h2 class="mb-1 font-semibold">Alamat</h2>
            <address class="leading-relaxed text-villa-line not-italic">Jl. Raya Padonan, Gg.
                Strawberry<br>Tibubeneng, Badung, Bali</address>
        </div>
        <nav aria-label="Navigasi footer" class="flex flex-col items-start gap-1 text-villa-line">
            <h2 class="mb-1 font-semibold text-villa-cream">Navigasi</h2>
            <a href="{{ route('home') }}" class="hover:underline">Beranda</a>
            <a href="{{ route('villas.index') }}" class="hover:underline">Kamar</a>
            <a href="{{ route('home') }}#destinasi" class="hover:underline">Destinasi Wisata</a>
            <a href="{{ route('availability.index') }}" class="hover:underline">Kalender</a>
        </nav>
        <div>
            <h2 class="mb-1 font-semibold">Villa</h2>
            <a href="{{ route('home') }}#tentang-villa" class="text-villa-line hover:underline">Tentang Wahyu
                Villa</a>
        </div>
    </div>
    <div class="villa-wrap border-t border-white/25 py-3 text-center text-xs text-villa-cream">
        © {{ now()->year }} Wahyu Villa Canggu
    </div>
</footer>
