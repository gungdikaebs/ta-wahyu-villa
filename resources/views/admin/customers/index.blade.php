<x-layouts.dashboard title="Kelola Pelanggan">
    <div class="flex flex-col gap-6 sm:gap-8">
        <header>
            <p class="text-[13px] font-medium text-villa-muted">Panel admin</p>
            <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-villa-ink sm:text-[1.75rem]">Kelola Pelanggan</h1>
            <p class="mt-2 max-w-[60ch] text-base leading-relaxed text-villa-muted">
                Lihat daftar akun pelanggan, kontak WhatsApp, dan riwayat reservasi online mereka.
            </p>
        </header>

        <section aria-label="Daftar pelanggan" class="overflow-hidden rounded-2xl border border-villa-line bg-villa-card">
            <div class="flex flex-col gap-4 border-b border-villa-line px-4 py-4 sm:px-6 sm:py-5 xl:flex-row xl:items-end xl:justify-between">
                <div class="pb-1">
                    <h2 class="text-lg font-semibold tracking-tight text-villa-ink">Daftar pelanggan</h2>
                    <p class="mt-1 text-sm tabular-nums text-villa-muted">
                        {{ $customers->total() }} pelanggan {{ $search === '' ? 'terdaftar' : 'ditemukan' }}
                    </p>
                </div>

                <form method="GET" action="{{ route('admin.customers.index') }}" class="flex w-full flex-col gap-2.5 sm:w-auto sm:flex-row sm:flex-wrap sm:items-end">
                    <div class="w-full min-w-0 sm:w-72">
                        <label for="customer-search" class="mb-1.5 block text-sm font-medium text-villa-ink">Cari pelanggan</label>
                        <input id="customer-search" type="search" name="q" value="{{ $search }}" maxlength="100"
                            placeholder="Nama, email, atau nomor HP"
                            class="min-h-11 w-full rounded-lg border border-villa-line bg-white px-3.5 py-2 text-sm text-villa-ink transition-colors hover:border-villa-accent/55 focus:border-villa-accent">
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="submit" class="villa-btn-primary flex-1 justify-center sm:flex-none">
                            <x-icon name="search" class="size-4" /> Cari
                        </button>
                        @if ($search !== '')
                            <a href="{{ route('admin.customers.index') }}" class="villa-btn-secondary flex-1 justify-center sm:flex-none">Hapus pencarian</a>
                        @endif
                    </div>
                </form>
            </div>

            @if ($customers->isNotEmpty())
                {{-- Mobile card layout --}}
                <ul class="divide-y divide-villa-line md:hidden">
                    @foreach ($customers as $customer)
                        @php
                            $initials = collect(explode(' ', trim($customer->name)))
                                ->filter()
                                ->take(2)
                                ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                                ->implode('');
                            $detailUrl = route('admin.customers.show', [
                                'customer' => $customer,
                                'q' => $search !== '' ? $search : null,
                                'page' => $customers->currentPage() > 1 ? $customers->currentPage() : null,
                            ]);
                        @endphp
                        <li class="flex flex-col gap-3.5 px-4 py-4">
                            <div class="flex items-center gap-3">
                                @if ($customer->photoUrl() !== null)
                                    <img src="{{ $customer->photoUrl() }}" alt=""
                                        class="size-10 shrink-0 rounded-full border border-villa-line object-cover">
                                @else
                                    <span aria-hidden="true"
                                        class="flex size-10 shrink-0 items-center justify-center rounded-full border border-villa-line bg-villa-tint text-xs font-semibold text-villa-accent">
                                        {{ $initials !== '' ? $initials : 'U' }}
                                    </span>
                                @endif
                                <div class="min-w-0">
                                    <p class="font-semibold wrap-anywhere text-villa-ink">{{ $customer->name }}</p>
                                    <p class="mt-0.5 text-[13px] wrap-anywhere text-villa-muted">{{ $customer->email }}</p>
                                </div>
                            </div>

                            <dl class="grid grid-cols-2 gap-x-4 gap-y-2.5 text-sm">
                                <div class="min-w-0">
                                    <dt class="text-[12px] font-medium text-villa-muted">WhatsApp</dt>
                                    <dd class="mt-0.5">
                                        @if ($whatsappUrl = $customer->whatsappUrl())
                                            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer"
                                                class="inline-flex items-center font-medium tabular-nums wrap-anywhere text-emerald-800 hover:underline">
                                                {{ $customer->phone }}
                                            </a>
                                        @else
                                            <span class="text-[13px] text-villa-muted">Belum diisi</span>
                                        @endif
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-[12px] font-medium text-villa-muted">Reservasi</dt>
                                    <dd class="mt-0.5 tabular-nums text-villa-ink">{{ $customer->reservations_count }} reservasi</dd>
                                </div>
                                <div class="col-span-2">
                                    <dt class="text-[12px] font-medium text-villa-muted">Tanggal daftar</dt>
                                    <dd class="mt-0.5 tabular-nums text-villa-muted">
                                        @if ($customer->created_at !== null)
                                            <time datetime="{{ $customer->created_at->toIso8601String() }}">
                                                {{ $customer->created_at->copy()->timezone(config('app.villa_timezone'))->locale('id')->translatedFormat('d F Y') }}
                                            </time>
                                        @else
                                            <span>Belum tercatat</span>
                                        @endif
                                    </dd>
                                </div>
                            </dl>

                            <a href="{{ $detailUrl }}"
                                aria-label="Lihat detail {{ $customer->name }}"
                                class="villa-btn-secondary min-h-11 w-full justify-center text-sm">
                                <span>Detail</span>
                                <x-icon name="arrow-right" class="size-4" />
                            </a>
                        </li>
                    @endforeach
                </ul>

                {{-- Tablet & desktop table layout --}}
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full min-w-[44rem] border-collapse text-left">
                        <thead>
                            <tr class="border-b border-villa-line bg-villa-cream/60 text-[13px] font-medium text-villa-muted">
                                <th scope="col" class="px-6 py-3.5">Pelanggan</th>
                                <th scope="col" class="px-6 py-3.5 whitespace-nowrap">WhatsApp</th>
                                <th scope="col" class="px-6 py-3.5 whitespace-nowrap">Reservasi</th>
                                <th scope="col" class="px-6 py-3.5 whitespace-nowrap">Tanggal daftar</th>
                                <th scope="col" class="px-6 py-3.5 text-right whitespace-nowrap">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-villa-line text-sm">
                            @foreach ($customers as $customer)
                                @php
                                    $initials = collect(explode(' ', trim($customer->name)))
                                        ->filter()
                                        ->take(2)
                                        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                                        ->implode('');
                                    $detailUrl = route('admin.customers.show', [
                                        'customer' => $customer,
                                        'q' => $search !== '' ? $search : null,
                                        'page' => $customers->currentPage() > 1 ? $customers->currentPage() : null,
                                    ]);
                                @endphp
                                <tr class="transition-colors hover:bg-villa-cream/50">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3.5">
                                            @if ($customer->photoUrl() !== null)
                                                <img src="{{ $customer->photoUrl() }}" alt=""
                                                    class="size-10 shrink-0 rounded-full border border-villa-line object-cover">
                                            @else
                                                <span aria-hidden="true"
                                                    class="flex size-10 shrink-0 items-center justify-center rounded-full border border-villa-line bg-villa-tint text-xs font-semibold text-villa-accent">
                                                    {{ $initials !== '' ? $initials : 'U' }}
                                                </span>
                                            @endif
                                            <div class="min-w-0">
                                                <p class="font-semibold wrap-anywhere text-villa-ink">{{ $customer->name }}</p>
                                                <p class="mt-0.5 text-[13px] wrap-anywhere text-villa-muted">{{ $customer->email }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if ($whatsappUrl = $customer->whatsappUrl())
                                            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer"
                                                class="inline-flex items-center gap-1.5 font-medium tabular-nums text-emerald-800 hover:underline">
                                                {{ $customer->phone }}
                                            </a>
                                        @else
                                            <span class="text-[13px] text-villa-muted">Belum diisi</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap tabular-nums text-villa-ink">
                                        {{ $customer->reservations_count }} reservasi
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap tabular-nums text-villa-muted">
                                        @if ($customer->created_at !== null)
                                            <time datetime="{{ $customer->created_at->toIso8601String() }}">
                                                {{ $customer->created_at->copy()->timezone(config('app.villa_timezone'))->locale('id')->translatedFormat('d F Y') }}
                                            </time>
                                        @else
                                            <span>Belum tercatat</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right whitespace-nowrap">
                                        <a href="{{ $detailUrl }}"
                                            aria-label="Lihat detail {{ $customer->name }}"
                                            class="villa-btn-secondary min-h-10 text-sm">
                                            <span>Detail</span>
                                            <x-icon name="arrow-right" class="size-4" />
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="px-4 py-10 text-base text-villa-muted sm:px-6">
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
                    class="flex flex-col gap-3 border-t border-villa-line px-4 py-4 text-sm text-villa-muted sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <p class="tabular-nums">
                        @if ($customers->isNotEmpty())
                            Menampilkan {{ $customers->firstItem() }}–{{ $customers->lastItem() }} dari {{ $customers->total() }} pelanggan
                        @endif
                    </p>
                    <div class="flex w-full flex-wrap gap-2 sm:w-auto">
                        @if ($customers->currentPage() > $customers->lastPage())
                            <a href="{{ $customers->url(1) }}" class="villa-btn-secondary flex-1 justify-center sm:flex-none">Halaman pertama</a>
                        @elseif ($customers->previousPageUrl())
                            <a href="{{ $customers->previousPageUrl() }}" rel="prev" class="villa-btn-secondary flex-1 justify-center sm:flex-none">Sebelumnya</a>
                        @endif
                        @if ($customers->nextPageUrl())
                            <a href="{{ $customers->nextPageUrl() }}" rel="next" class="villa-btn-secondary flex-1 justify-center sm:flex-none">Berikutnya</a>
                        @endif
                    </div>
                </nav>
            @endif
        </section>
    </div>
</x-layouts.dashboard>
