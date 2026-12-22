<x-layouts.dashboard :title="'Edit ' . $unit->name">
    @php
        $inputClass = 'mt-1.5 block min-h-12 w-full rounded-lg border border-villa-line bg-villa-card px-3.5 py-2.5 text-base text-villa-ink transition-colors focus:border-villa-accent';
    @endphp

    <div class="flex max-w-3xl flex-col gap-6">
        <header>
            <a href="{{ route('admin.villa-units.index') }}" class="villa-link min-h-11 text-sm font-semibold text-villa-accent">
                ← Kembali ke daftar kamar
            </a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-villa-ink sm:text-[1.75rem]">Edit {{ $unit->name }}</h1>
            <p class="mt-1.5 text-base text-villa-muted">
                Sesuaikan deskripsi, kapasitas, tarif, dan foto yang ditampilkan kepada tamu.
            </p>
        </header>

        <form method="POST" action="{{ route('admin.villa-units.update', $unit) }}" enctype="multipart/form-data"
            class="flex flex-col gap-5 rounded-2xl border border-villa-line bg-villa-card p-6 sm:p-8">
            @csrf
            @method('PATCH')

            @include('admin.villa-units.fields', ['unit' => $unit])

            <div class="pt-1">
                <button type="submit" class="villa-btn-primary w-full sm:w-auto">
                    Simpan perubahan
                </button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
