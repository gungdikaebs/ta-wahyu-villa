<x-layouts.public-site title="Halaman Tidak Ditemukan | Wahyu Villa Canggu">
    <section aria-labelledby="not-found-title" class="villa-wrap flex min-h-[calc(100svh-14rem)] flex-col items-center justify-center py-16 text-center sm:py-24">
        <div data-enter="copy">
            <p aria-hidden="true" class="villa-serif villa-float text-[clamp(4.5rem,10vw,7.5rem)] leading-none font-bold tracking-[-0.04em] text-villa-accent/25 select-none">
                404
            </p>
        </div>
        <h1 id="not-found-title" data-enter="media" class="villa-serif mt-3 text-[clamp(1.85rem,3.5vw,2.75rem)] leading-tight font-bold tracking-[-0.03em] text-villa-dark">
            {{ __('Halaman tidak ditemukan') }}
        </h1>
        <p data-enter="media" class="mt-3 max-w-[44ch] text-base leading-relaxed text-villa-muted">
            {{ __('Halaman yang Anda cari mungkin sudah dipindahkan atau tidak lagi tersedia.') }}
        </p>

        <div data-enter="late" class="mt-8 flex flex-col gap-3 sm:flex-row">
            <a href="{{ route('home') }}"
                class="group inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-villa-accent px-6 text-sm font-semibold text-white transition-all hover:-translate-y-0.5 hover:bg-villa-dark motion-safe:active:translate-y-px motion-safe:active:scale-[0.98]">
                <span>{{ __('Kembali ke beranda') }}</span>
                <x-icon name="arrow-right" class="size-4 motion-safe:transition-transform motion-safe:group-hover:translate-x-0.5" />
            </a>
            <a href="{{ route('availability.index') }}"
                class="inline-flex min-h-12 items-center justify-center rounded-xl border border-villa-accent px-6 text-sm font-semibold text-villa-accent transition-all hover:-translate-y-0.5 hover:bg-villa-tint motion-safe:active:translate-y-px motion-safe:active:scale-[0.98]">
                {{ __('Cek ketersediaan') }}
            </a>
        </div>
    </section>
</x-layouts.public-site>
