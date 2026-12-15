<x-layouts.dashboard title="Dashboard">
    <div class="flex flex-col gap-6">
        <div class="rounded-2xl border border-villa-line bg-villa-card p-6 shadow-xs">
            <h1 class="text-2xl font-bold text-villa-ink">
                Selamat datang, {{ $user->name }}
            </h1>
            <p class="mt-1 text-sm text-villa-muted">
                Anda masuk sebagai <span class="font-medium text-villa-ink">{{ $user->role->label() }}</span> ({{ $user->email }}).
            </p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="rounded-xl border border-villa-line bg-villa-card p-5 shadow-xs">
                <p class="text-sm font-medium text-villa-muted">Status Akun</p>
                <p class="mt-2 text-lg font-semibold text-emerald-700">Aktif</p>
            </div>

            <div class="rounded-xl border border-villa-line bg-villa-card p-5 shadow-xs">
                <p class="text-sm font-medium text-villa-muted">Role</p>
                <p class="mt-2 text-lg font-semibold text-villa-ink">{{ $user->role->label() }}</p>
            </div>

            <div class="rounded-xl border border-villa-line bg-villa-card p-5 shadow-xs">
                <p class="text-sm font-medium text-villa-muted">Modul Booking</p>
                <p class="mt-2 text-sm text-villa-muted">Siap dikembangkan sesuai kebutuhan fitur booking Anda.</p>
            </div>
        </div>
    </div>
</x-layouts.dashboard>
