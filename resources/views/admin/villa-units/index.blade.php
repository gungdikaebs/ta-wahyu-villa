<x-layouts.dashboard title="Kelola Unit Villa">
    <div class="mx-auto flex max-w-3xl flex-col gap-5">
        <div>
            <a href="{{ route('admin.dashboard') }}" class="text-sm font-medium text-villa-accent hover:underline">
                Dashboard Admin
            </a>
            <h1 class="mt-2 text-2xl font-bold text-villa-ink">Kelola Unit Villa</h1>
        </div>

        @if (session('status'))
            <p role="status" class="rounded-lg bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('status') }}
            </p>
        @endif

        <ul class="divide-y divide-villa-line rounded-xl border border-villa-line bg-villa-card">
            @forelse ($units as $unit)
                <li class="flex flex-wrap items-center justify-between gap-3 p-4 sm:px-5">
                    <span class="font-medium text-villa-ink">{{ $unit->name }}</span>
                    <a href="{{ route('admin.villa-units.edit', $unit) }}"
                        aria-label="Edit {{ $unit->name }}"
                        class="rounded-lg border border-villa-line px-3 py-1.5 text-sm font-semibold hover:bg-villa-tint">
                        Edit
                    </a>
                </li>
            @empty
                <li class="p-4 text-sm text-villa-muted">Data unit belum tersedia.</li>
            @endforelse
        </ul>
    </div>
</x-layouts.dashboard>
