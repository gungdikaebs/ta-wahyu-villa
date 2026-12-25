<x-layouts.dashboard title="Destinasi wisata">
    <div class="flex flex-col gap-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-villa-ink">Destinasi wisata</h1>
                <p class="mt-2 text-sm text-villa-muted">Tiga destinasi aktif dengan urutan terkecil tampil di beranda.</p>
            </div>
            <a class="villa-btn-primary" href="{{ route('admin.destinations.create') }}">
                <x-icon name="plus" class="size-4" /> Tambah destinasi
            </a>
        </header>
        @if (session('status'))
            <p role="status" class="rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</p>
        @endif
        <ul class="divide-y divide-villa-line rounded-2xl border border-villa-line bg-villa-card">
            @forelse ($destinations as $destination)
                <li class="flex flex-wrap items-center gap-4 p-4 sm:px-6">
                    <img src="{{ $destination->photoUrl() }}" class="size-16 rounded-lg object-cover" alt="">
                    <div class="min-w-0 flex-1 wrap-anywhere">
                        <h2 class="font-semibold">{{ $destination->name_id }}</h2>
                        <p class="text-sm text-villa-muted">{{ $destination->name_en }}</p>
                        <p class="mt-1 text-sm text-villa-muted">Urutan {{ $destination->position }} · {{ $destination->distanceLabel() ?? 'Jarak belum diisi' }}</p>
                    </div>
                    <span @class(['rounded-lg px-3 py-1 text-sm font-medium', 'bg-emerald-50 text-emerald-800' => $destination->is_visible, 'bg-villa-tint text-villa-muted' => ! $destination->is_visible])>
                        {{ $destination->is_visible ? 'Tampil' : 'Tersembunyi' }}
                    </span>
                    <a class="villa-btn-secondary" href="{{ route('admin.destinations.edit', $destination) }}" aria-label="Edit {{ $destination->name_id }}">Edit</a>
                </li>
            @empty
                <li class="p-6 text-villa-muted">Belum ada destinasi.</li>
            @endforelse
        </ul>
    </div>
</x-layouts.dashboard>
