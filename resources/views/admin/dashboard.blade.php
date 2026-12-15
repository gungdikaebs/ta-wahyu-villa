<x-layouts.dashboard title="Admin Dashboard">
    <div class="flex flex-col gap-6">
        <div class="rounded-2xl border border-villa-line bg-villa-tint p-6 shadow-xs">
            <span class="inline-flex rounded-full bg-villa-accent px-2.5 py-0.5 text-xs font-semibold text-villa-accent-ink">
                Admin Area
            </span>
            <h1 class="mt-3 text-2xl font-bold text-villa-ink">
                Dashboard Administrator
            </h1>
            <p class="mt-1 text-sm text-villa-muted">
                Halo {{ $user->name }}, halaman ini hanya dapat diakses oleh pengguna dengan role Admin.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="rounded-xl border border-villa-line bg-villa-card p-5 shadow-xs">
                <p class="text-sm font-medium text-villa-muted">Total Pengguna Terdaftar</p>
                <p class="mt-2 text-3xl font-bold text-villa-ink">{{ $totalUsers }}</p>
            </div>

            <div class="rounded-xl border border-villa-line bg-villa-card p-5 shadow-xs">
                <p class="text-sm font-medium text-villa-muted">Role Aktif</p>
                <p class="mt-2 text-lg font-semibold text-villa-accent">{{ $user->role->label() }}</p>
            </div>

            <div class="rounded-xl border border-villa-line bg-villa-card p-5 shadow-xs">
                <a href="{{ route('admin.villa-units.index') }}" class="text-sm font-semibold text-villa-accent hover:underline">
                    Kelola Unit Villa
                </a>
                <p class="mt-2 text-sm text-villa-muted">Edit informasi, tarif, dan foto Unit 1 serta Unit 2.</p>
            </div>
            <div class="rounded-xl border border-villa-line bg-villa-card p-5 shadow-xs">
                <a href="{{ route('admin.schedule') }}" class="text-sm font-semibold text-villa-accent hover:underline">
                    Jadwal dan Reservasi Offline
                </a>
                <p class="mt-2 text-sm text-villa-muted">Pantau jadwal unit dan catat pemesanan dari luar website.</p>
            </div>
        </div>
    </div>
</x-layouts.dashboard>
