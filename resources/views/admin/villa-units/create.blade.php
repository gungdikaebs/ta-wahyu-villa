<x-layouts.dashboard title="Tambah Kamar">
    @php
        $inputClass = 'mt-1.5 block min-h-12 w-full rounded-lg border border-villa-line bg-villa-card px-3.5 py-2.5 text-base text-villa-ink transition-colors focus:border-villa-accent';
        $unit = null;
    @endphp

    <div class="flex max-w-3xl flex-col gap-6">
        <header>
            <a href="{{ route('admin.villa-units.index') }}" class="villa-link min-h-11 text-sm font-semibold text-villa-accent">
                ← Kembali ke daftar kamar
            </a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-villa-ink sm:text-[1.75rem]">Tambah Kamar</h1>
            <p class="mt-1.5 text-base text-villa-muted">Nomor kamar dibuat otomatis saat data disimpan.</p>
        </header>

        <form method="POST" action="{{ route('admin.villa-units.store') }}" enctype="multipart/form-data"
            class="flex flex-col gap-5 rounded-2xl border border-villa-line bg-villa-card p-6 sm:p-8">
            @csrf
            @include('admin.villa-units.fields', ['unit' => $unit])
            <div class="pt-1">
                <button type="submit" class="villa-btn-primary w-full sm:w-auto">Simpan kamar</button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
