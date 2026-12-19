<x-layouts.dashboard title="Kelola Pelanggan">
    <div class="flex flex-col gap-6">
        <header>
            <h1 class="text-2xl font-bold tracking-tight text-villa-ink sm:text-[1.75rem]">Kelola Pelanggan</h1>
        </header>

        <section aria-label="Daftar pelanggan" class="overflow-hidden rounded-2xl border border-villa-line bg-villa-card">
            <div class="flex flex-col gap-4 border-b border-villa-line px-4 py-5 sm:px-6 xl:flex-row xl:items-end xl:justify-between">
                <div class="pb-1">
                    <h2 class="text-lg font-semibold text-villa-ink">Daftar pelanggan</h2>
                    <p class="mt-1 text-sm text-villa-muted">{{ $customers->total() }} pelanggan {{ $search === '' ? 'terdaftar' : 'ditemukan' }}</p>
                </div>

                <form method="GET" action="{{ route('admin.customers.index') }}" class="flex flex-wrap items-end gap-2">
                    <div class="min-w-0 grow sm:min-w-64">
                        <label for="customer-search" class="mb-1.5 block text-sm font-semibold text-villa-ink">Cari pelanggan</label>
                        <input id="customer-search" type="search" name="q" value="{{ $search }}" maxlength="100"
                            placeholder="Nama atau email"
                            class="min-h-11 w-full rounded-lg border border-villa-muted/50 bg-villa-card px-3 py-2 text-sm text-villa-ink">
                    </div>
                    <button type="submit" class="villa-btn-primary">
                        <x-icon name="search" class="size-4" /> Cari
                    </button>
                    @if ($search !== '')
                        <a href="{{ route('admin.customers.index') }}" class="villa-btn-secondary">Hapus pencarian</a>
                    @endif
                </form>
            </div>

            @if ($customers->isNotEmpty())
                <table class="w-full table-fixed text-left">
                    <thead class="border-b border-villa-line bg-villa-tint text-sm text-villa-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-medium sm:px-6">Pelanggan</th>
                            <th scope="col" class="w-28 px-4 py-3 font-medium sm:w-52 sm:px-6">Tanggal daftar</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-villa-line">
                        @foreach ($customers as $customer)
                            <tr>
                                <td class="px-4 py-3.5 sm:px-6">
                                    <p class="font-semibold wrap-anywhere text-villa-ink">{{ $customer->name }}</p>
                                    <p class="mt-0.5 text-sm wrap-anywhere text-villa-muted">{{ $customer->email }}</p>
                                    <a href="{{ route('admin.customers.show', [
                                        'customer' => $customer,
                                        'q' => $search !== '' ? $search : null,
                                        'page' => $customers->currentPage() > 1 ? $customers->currentPage() : null,
                                    ]) }}"
                                        aria-label="Lihat detail {{ $customer->name }}"
                                        class="villa-link mt-1 min-h-11 text-sm font-semibold text-villa-accent">
                                        Lihat detail <span aria-hidden="true">→</span>
                                    </a>
                                </td>
                                <td class="px-4 py-3.5 text-sm tabular-nums text-villa-muted sm:px-6">
                                    @if ($customer->created_at !== null)
                                        <time datetime="{{ $customer->created_at->toIso8601String() }}">{{ $customer->created_at->copy()->timezone(config('app.villa_timezone'))->locale('id')->translatedFormat('d M Y') }}</time>
                                    @else
                                        <span>Belum tercatat</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <p class="px-4 py-8 text-sm text-villa-muted sm:px-6">
                    @if ($customers->total() > 0)
                        Tidak ada pelanggan pada halaman ini.
                    @elseif ($search !== '')
                        Pelanggan tidak ditemukan. Coba kata kunci lain.
                    @else
                        Belum ada pelanggan yang mendaftar.
                    @endif
                </p>
            @endif

            @if ($customers->hasPages())
                <nav aria-label="Halaman daftar pelanggan"
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-villa-line px-4 py-4 text-sm text-villa-muted sm:px-6">
                    <p>
                        @if ($customers->isNotEmpty())
                            Menampilkan {{ $customers->firstItem() }}–{{ $customers->lastItem() }} dari {{ $customers->total() }} pelanggan
                        @endif
                    </p>
                    <div class="flex flex-wrap gap-2">
                        @if ($customers->currentPage() > $customers->lastPage())
                            <a href="{{ $customers->url(1) }}" class="villa-btn-secondary">Halaman pertama</a>
                        @elseif ($customers->previousPageUrl())
                            <a href="{{ $customers->previousPageUrl() }}" rel="prev" class="villa-btn-secondary">Sebelumnya</a>
                        @endif
                        @if ($customers->nextPageUrl())
                            <a href="{{ $customers->nextPageUrl() }}" rel="next" class="villa-btn-secondary">Berikutnya</a>
                        @endif
                    </div>
                </nav>
            @endif
        </section>
    </div>
</x-layouts.dashboard>
