<x-layouts.dashboard title="Dashboard">
    <div class="flex flex-col gap-8">
        <header class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="max-w-2xl">
                <p class="text-[13px] font-medium text-villa-muted">Akun tamu · {{ $user->email }}</p>
                <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-villa-ink sm:text-[1.75rem]">
                    Selamat datang, {{ $user->name }}
                </h1>
                <p class="mt-2 text-base leading-relaxed text-villa-muted">
                    Anda masuk sebagai <span class="font-semibold text-villa-ink">{{ $user->role->label() }}</span>. Periksa jadwal kosong sebelum merencanakan masa menginap di Wahyu Villa Canggu.
                </p>
            </div>

            <a href="{{ route('availability.index') }}" class="villa-btn-primary w-full sm:w-auto sm:shrink-0">
                <span>Cek ketersediaan villa</span>
                <x-icon name="arrow-right" class="villa-arrow size-4" />
            </a>
        </header>

        <section aria-label="Informasi akun" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 lg:gap-6">
            <div class="rounded-2xl border border-villa-line bg-villa-card p-6">
                <span class="text-[13px] font-medium text-villa-muted">Status akun</span>
                <p class="mt-3 text-xl font-semibold text-emerald-700">Aktif</p>
                <p class="mt-2 text-[15px] text-villa-ink/80">Akun terverifikasi untuk akses portal tamu.</p>
            </div>

            <div class="rounded-2xl border border-villa-line bg-villa-card p-6">
                <span class="text-[13px] font-medium text-villa-muted">Peran akun</span>
                <p class="mt-3 text-xl font-semibold text-villa-ink">{{ $user->role->label() }}</p>
                <p class="mt-2 text-[15px] text-villa-ink/80">Akses melihat katalog unit dan ketersediaan.</p>
            </div>

            <a href="{{ route('villas.index') }}"
                class="villa-card-link group flex flex-col justify-between rounded-2xl border border-villa-line bg-villa-card p-6">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[13px] font-medium text-villa-muted">Katalog unit</span>
                    <x-icon name="arrow-right" class="villa-arrow size-4 text-villa-muted group-hover:text-villa-accent" />
                </div>
                <p class="mt-3 text-xl font-semibold text-villa-ink">Unit 1 &amp; Unit 2</p>
                <p class="mt-2 text-[15px] text-villa-ink/80">Lihat fasilitas, kapasitas, dan tarif malam.</p>
            </a>
        </section>
    </div>
</x-layouts.dashboard>
