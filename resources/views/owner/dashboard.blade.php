<x-layouts.dashboard title="Dashboard Pemilik">
    <div class="flex flex-col gap-1 rounded-2xl border border-villa-line bg-villa-card p-6 shadow-xs">
        <h1 class="text-2xl font-bold text-villa-ink">Dashboard Pemilik</h1>

        <p class="text-sm text-villa-muted">
            Selamat datang, {{ auth()->user()->name }}.
        </p>
        <a href="{{ route('owner.schedule') }}" class="mt-3 inline-flex min-h-11 w-fit items-center text-sm font-semibold text-villa-accent hover:underline">
            Lihat jadwal villa
        </a>
    </div>
</x-layouts.dashboard>
