<x-layouts.dashboard title="Dashboard Pemilik">
    <div class="flex flex-col gap-8">
        <header class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="max-w-2xl">
                <p class="text-[13px] font-medium text-villa-muted">Panel pemilik · {{ auth()->user()->name }}</p>
                <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-villa-ink sm:text-[1.75rem]">
                    Dashboard Pemilik
                </h1>
                <p class="mt-2 text-base leading-relaxed text-villa-muted">
                    Pantau status ketersediaan dan jadwal menginap Kamar 1 dan Kamar 2 di Wahyu Villa Canggu.
                </p>
            </div>

            <a href="{{ route('owner.schedule') }}" class="villa-btn-primary w-full sm:w-auto sm:shrink-0">
                <span>Lihat jadwal villa</span>
                <x-icon name="arrow-right" class="villa-arrow size-4" />
            </a>
        </header>

        <section aria-label="Ringkasan pemilik" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:gap-6">
            <div class="rounded-2xl border border-villa-line bg-villa-card p-6">
                <span class="text-[13px] font-medium text-villa-muted">Peran akses</span>
                <p class="mt-3 text-xl font-semibold tracking-tight text-villa-ink">
                    {{ auth()->user()->role->label() }}
                </p>
                <p class="mt-2 text-[15px] leading-relaxed text-villa-ink/80">
                    Pemantauan jadwal operasional per kamar tanpa menampilkan data pribadi tamu.
                </p>
            </div>

            <a href="{{ route('owner.schedule') }}"
                class="villa-card-link group flex flex-col justify-between rounded-2xl border border-villa-line bg-villa-card p-6">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[13px] font-medium text-villa-muted">Kalender operasional</span>
                    <x-icon name="arrow-right" class="villa-arrow size-4 text-villa-muted group-hover:text-villa-accent" />
                </div>
                <p class="mt-3 text-xl font-semibold tracking-tight text-villa-ink">
                    Jadwal Kamar 1 &amp; Kamar 2
                </p>
                <p class="mt-2 text-[15px] leading-relaxed text-villa-ink/80">
                    Periksa tanggal tersedia dan tanggal terisi setiap bulan.
                </p>
            </a>
        </section>
    </div>
</x-layouts.dashboard>
