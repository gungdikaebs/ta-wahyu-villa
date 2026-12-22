<x-layouts.dashboard title="Kelola Kamar">
    <div class="flex flex-col gap-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <a href="{{ route('admin.dashboard') }}" class="villa-link min-h-11 text-sm font-semibold text-villa-accent">
                    ← Dashboard Admin
                </a>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-villa-ink sm:text-[1.75rem]">Kelola Kamar</h1>
                <p class="mt-1.5 text-base text-villa-muted">
                    Tambah dan perbarui informasi, kapasitas, tarif per malam, dan foto setiap kamar.
                </p>
            </div>
            <a href="{{ route('admin.villa-units.create') }}" class="villa-btn-primary">
                <x-icon name="plus" class="size-4" /> Tambah kamar
            </a>
        </header>

        @if (session('status'))
            <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-3.5 text-sm font-medium text-emerald-800">
                {{ session('status') }}
            </p>
        @endif

        <ul class="divide-y divide-villa-line overflow-hidden rounded-2xl border border-villa-line bg-villa-card">
            @forelse ($units as $unit)
                <li class="flex flex-wrap items-center justify-between gap-4 px-6 py-4 transition-colors hover:bg-villa-cream/50">
                    <div class="min-w-0">
                        <p class="text-base font-semibold text-villa-ink">{{ $unit->name }}</p>
                        <p class="mt-0.5 text-sm tabular-nums text-villa-muted">
                            Kamar #{{ $unit->number }} ·
                            {{ $unit->capacity !== null ? $unit->capacity . ' tamu' : 'Kapasitas belum diatur' }}
                            ·
                            {{ $unit->nightly_rate !== null ? 'Rp ' . number_format($unit->nightly_rate, 0, ',', '.') . ' / malam' : 'Tarif belum diatur' }}
                        </p>
                    </div>
                    <a href="{{ route('admin.villa-units.edit', $unit) }}"
                        aria-label="Edit {{ $unit->name }}"
                        class="villa-btn-secondary">
                        Edit
                    </a>
                </li>
            @empty
                <li class="px-6 py-8 text-base text-villa-muted">Data kamar belum tersedia.</li>
            @endforelse
        </ul>
    </div>
</x-layouts.dashboard>
