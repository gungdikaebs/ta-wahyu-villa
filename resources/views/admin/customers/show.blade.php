@php
    $initials = collect(explode(' ', trim($customer->name)))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $photoUrl = $customer->photoUrl();
    $whatsappUrl = $customer->whatsappUrl('Halo '.$customer->name.', kami dari Wahyu Villa Canggu.');
@endphp

<x-layouts.dashboard title="Detail Pelanggan">
    <div class="flex flex-col gap-6 sm:gap-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <a href="{{ $listUrl }}" class="villa-link min-h-11 text-sm font-semibold text-villa-accent">
                    <span aria-hidden="true">←</span> Kembali ke daftar pelanggan
                </a>

                <div class="mt-3 flex items-center gap-3.5 sm:gap-4">
                    @if ($photoUrl !== null)
                        <img src="{{ $photoUrl }}" alt="Foto profil {{ $customer->name }}"
                            class="size-12 shrink-0 rounded-full border border-villa-line object-cover sm:size-14">
                    @else
                        <span aria-hidden="true"
                            class="flex size-12 shrink-0 items-center justify-center rounded-full border border-villa-line bg-villa-tint text-base font-semibold text-villa-accent sm:size-14 sm:text-lg">
                            {{ $initials !== '' ? $initials : 'U' }}
                        </span>
                    @endif

                    <div class="min-w-0">
                        <h1 class="text-2xl font-bold wrap-anywhere tracking-tight text-villa-ink sm:text-[1.75rem]">
                            {{ $customer->name }}
                        </h1>
                        <p class="mt-0.5 text-sm text-villa-muted">
                            Pelanggan #{{ $customer->id }}
                            @if ($customer->created_at !== null)
                                · Bergabung
                                <time datetime="{{ $customer->created_at->toIso8601String() }}">
                                    {{ $customer->created_at->copy()->timezone(config('app.villa_timezone'))->locale('id')->translatedFormat('d F Y') }}
                                </time>
                            @endif
                        </p>
                    </div>
                </div>
            </div>

            @if ($whatsappUrl !== null)
                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer"
                    class="inline-flex min-h-11 w-full shrink-0 items-center justify-center gap-2 rounded-lg bg-emerald-700 px-5 text-sm font-semibold text-white transition-colors hover:bg-emerald-800 sm:w-auto">
                    <span>Hubungi via WhatsApp</span>
                </a>
            @endif
        </header>

        <section aria-label="Ringkasan pelanggan" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 lg:gap-6">
            <div class="rounded-2xl border border-villa-line bg-villa-card p-5 sm:p-6">
                <span class="text-[13px] font-medium text-villa-muted">Total reservasi</span>
                <p class="mt-3 text-3xl font-semibold tracking-tight tabular-nums text-villa-ink">{{ $stats['total'] }}</p>
                <p class="mt-1.5 text-sm text-villa-muted">Riwayat reservasi online</p>
            </div>

            <div class="rounded-2xl border border-villa-line bg-villa-card p-5 sm:p-6">
                <span class="text-[13px] font-medium text-villa-muted">Reservasi terkonfirmasi</span>
                <p class="mt-3 text-3xl font-semibold tracking-tight tabular-nums text-villa-ink">{{ $stats['confirmed'] }}</p>
                <p class="mt-1.5 text-sm text-villa-muted">Status disetujui admin</p>
            </div>

            <div class="rounded-2xl border border-villa-line bg-villa-card p-5 sm:col-span-2 sm:p-6 lg:col-span-1">
                <span class="text-[13px] font-medium text-villa-muted">Total pembayaran lunas</span>
                <p class="mt-3 text-2xl font-semibold tracking-tight tabular-nums text-villa-accent xl:text-3xl">
                    Rp {{ number_format($stats['total_paid'], 0, ',', '.') }}
                </p>
                <p class="mt-1.5 text-sm text-villa-muted">Transaksi terverifikasi</p>
            </div>
        </section>

        <div class="grid items-start gap-6 lg:grid-cols-[0.85fr_1.15fr]">
            <section aria-labelledby="customer-account-heading" class="min-w-0 overflow-hidden rounded-2xl border border-villa-line bg-villa-card">
                <h2 id="customer-account-heading" class="border-b border-villa-line px-4 py-4 text-base font-semibold text-villa-ink sm:px-6">
                    Informasi akun
                </h2>
                <dl class="divide-y divide-villa-line px-4 text-sm sm:px-6">
                    <div class="py-4">
                        <dt class="font-medium text-villa-muted">Email</dt>
                        <dd class="mt-1 wrap-anywhere font-medium text-villa-ink">{{ $customer->email }}</dd>
                    </div>
                    <div class="py-4">
                        <dt class="font-medium text-villa-muted">Nomor handphone (WhatsApp)</dt>
                        <dd class="mt-1 tabular-nums font-medium text-villa-ink">{{ $customer->phone ?: 'Belum diisi' }}</dd>
                    </div>
                    <div class="py-4">
                        <dt class="font-medium text-villa-muted">Tanggal daftar</dt>
                        <dd class="mt-1 font-medium text-villa-ink">
                            @if ($customer->created_at !== null)
                                <time datetime="{{ $customer->created_at->toIso8601String() }}">
                                    {{ $customer->created_at->copy()->timezone(config('app.villa_timezone'))->locale('id')->translatedFormat('d F Y') }}
                                </time>
                            @else
                                Belum tercatat
                            @endif
                        </dd>
                    </div>
                    <div class="py-4">
                        <dt class="font-medium text-villa-muted">ID pelanggan</dt>
                        <dd class="mt-1 tabular-nums font-medium text-villa-ink">{{ $customer->id }}</dd>
                    </div>
                    <div class="py-4">
                        <dt class="font-medium text-villa-muted">Jenis akun</dt>
                        <dd class="mt-1 font-medium text-villa-ink">Pelanggan</dd>
                    </div>
                </dl>
            </section>

            <section aria-labelledby="customer-reservations-heading" class="min-w-0 overflow-hidden rounded-2xl border border-villa-line bg-villa-card">
                <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-villa-line px-4 py-4 sm:px-6">
                    <h2 id="customer-reservations-heading" class="text-base font-semibold text-villa-ink">
                        Riwayat reservasi
                    </h2>
                    <span class="text-[13px] font-medium tabular-nums text-villa-muted">
                        {{ $reservations->count() }} reservasi
                    </span>
                </div>

                @if ($reservations->isEmpty())
                    <p class="px-4 py-10 text-base text-villa-muted sm:px-6">
                        Pelanggan ini belum memiliki riwayat reservasi online.
                    </p>
                @else
                    <ul class="divide-y divide-villa-line">
                        @foreach ($reservations as $reservation)
                            <li class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-villa-ink">
                                        Reservasi #{{ $reservation->id }}
                                        <span class="font-normal text-villa-muted">· {{ $reservation->units->pluck('name')->join(', ') ?: 'Kamar belum tercatat' }}</span>
                                    </p>
                                    <p class="mt-1 text-[13px] tabular-nums text-villa-muted">
                                        <time datetime="{{ $reservation->check_in->toDateString() }}">{{ $reservation->check_in->locale('id')->translatedFormat('d F Y') }}</time>
                                        –
                                        <time datetime="{{ $reservation->check_out->toDateString() }}">{{ $reservation->check_out->locale('id')->translatedFormat('d F Y') }}</time>
                                    </p>
                                    <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                        <x-reservation-status :status="$reservation->status" />
                                        <x-payment-status :status="$reservation->payment?->status" />
                                        @if ($reservation->total_amount !== null)
                                            <span class="text-[13px] font-semibold tabular-nums text-villa-ink">
                                                · Rp {{ number_format($reservation->total_amount, 0, ',', '.') }}
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <a href="{{ route('admin.reservations.show', $reservation) }}"
                                    aria-label="Detail reservasi {{ $reservation->id }}"
                                    class="villa-btn-secondary w-full shrink-0 justify-center sm:w-auto">
                                    <span>Detail</span>
                                    <x-icon name="arrow-right" class="size-4" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-layouts.dashboard>
