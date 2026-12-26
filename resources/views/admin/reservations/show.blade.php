<x-layouts.dashboard title="Detail Reservasi">
    <div class="flex flex-col gap-6">
        <header>
            <a href="{{ $listUrl }}" class="villa-link min-h-11 text-sm font-semibold text-villa-accent">
                <span aria-hidden="true">←</span> Kembali ke daftar reservasi
            </a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-villa-ink sm:text-[1.75rem]">Reservasi #{{ $reservation->id }}</h1>
            <p class="mt-1 text-sm wrap-anywhere text-villa-muted">{{ $reservation->guest_name }}</p>
        </header>

        @if (session('status'))
            <p role="status" class="max-w-3xl rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <div role="alert" class="max-w-3xl rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <p class="font-semibold">Permintaan belum berhasil diproses.</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section aria-labelledby="reservation-status-heading" class="max-w-3xl rounded-2xl border border-villa-line bg-villa-card p-4 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="reservation-status-heading" class="text-lg font-semibold text-villa-ink">Status reservasi</h2>
                <x-reservation-status :status="$reservation->status" />
            </div>

            @if ($reservation->source === 'online' && $reservation->status === \App\Enums\ReservationStatus::Pending)
                <p class="mt-3 text-sm leading-relaxed text-villa-muted">Kamar belum terkunci. Persetujuan akan memeriksa kembali ketersediaan dan kapasitas semua kamar sebelum menguncinya. Tagihan lunas otomatis berlaku selama 2 jam sejak persetujuan.</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('admin.reservations.status', $reservation) }}">
                        @csrf
                        <input type="hidden" name="status" value="confirmed">
                        <button type="submit" class="villa-btn-primary">Setujui reservasi</button>
                    </form>
                    <form method="POST" action="{{ route('admin.reservations.status', $reservation) }}">
                        @csrf
                        <input type="hidden" name="status" value="rejected">
                        <button type="submit" class="villa-btn-secondary">Tolak reservasi</button>
                    </form>
                </div>
            @elseif ($reservation->source === 'online' && $reservation->status === \App\Enums\ReservationStatus::Confirmed)
                <p class="mt-3 text-sm leading-relaxed text-villa-muted">Kamar telah dikunci untuk periode ini. Pembatalan akan melepas kembali semua kamar yang dipesan dan memerlukan penanganan refund bila pembayaran sudah lunas.</p>
                <form method="POST" action="{{ route('admin.reservations.status', $reservation) }}" class="mt-4">
                    @csrf
                    <input type="hidden" name="status" value="cancelled">
                    <button type="submit" class="villa-btn-secondary text-red-800 hover:bg-red-50">Batalkan reservasi</button>
                </form>
            @endif
        </section>

        <x-payment-details :reservation="$reservation" :admin="true" />

        <section aria-labelledby="reservation-heading" class="max-w-3xl rounded-2xl border border-villa-line bg-villa-card">
            <h2 id="reservation-heading" class="border-b border-villa-line px-4 py-4 text-lg font-semibold sm:px-6">Informasi menginap</h2>
            <dl class="grid gap-x-8 gap-y-5 p-4 sm:grid-cols-2 sm:p-6">
                <div>
                    <dt class="text-sm font-medium text-villa-muted">Nama tamu</dt>
                    <dd class="mt-1 wrap-anywhere">{{ $reservation->guest_name }}</dd>
                </div>
                @if ($reservation->source === 'online')
                    <div>
                        <dt class="text-sm font-medium text-villa-muted">Nomor handphone (WhatsApp)</dt>
                        <dd class="mt-1 tabular-nums">{{ $reservation->customer?->phone ?: 'Belum diisi' }}</dd>
                    </div>
                @endif
                <div>
                    <dt class="text-sm font-medium text-villa-muted">Sumber reservasi</dt>
                    <dd class="mt-1">{{ ucfirst($reservation->source) }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-villa-muted">Jumlah tamu</dt>
                    <dd class="mt-1">{{ $reservation->guests === null ? 'Tidak disebutkan' : $reservation->guests.' tamu' }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-villa-muted">Check-in</dt>
                    <dd class="mt-1"><time datetime="{{ $reservation->check_in->toDateString() }}">{{ $reservation->check_in->locale('id')->translatedFormat('d F Y') }}</time></dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-villa-muted">Check-out</dt>
                    <dd class="mt-1"><time datetime="{{ $reservation->check_out->toDateString() }}">{{ $reservation->check_out->locale('id')->translatedFormat('d F Y') }}</time></dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-villa-muted">Jumlah malam</dt>
                    <dd class="mt-1">{{ (int) $reservation->check_in->diffInDays($reservation->check_out) }} malam</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-villa-muted">Kamar dipesan</dt>
                    <dd class="mt-1">{{ $reservation->units->pluck('name')->join(', ') ?: 'Kamar belum tercatat' }}</dd>
                </div>
            </dl>
            <div class="flex flex-wrap gap-2 border-t border-villa-line p-4 sm:px-6">
                <a href="{{ route('admin.schedule', ['month' => $reservation->check_in->format('Y-m')]) }}" class="villa-btn-secondary">
                    <x-icon name="calendar" class="size-4" />
                    {{ $reservation->status === \App\Enums\ReservationStatus::Confirmed ? 'Lihat di kalender' : 'Periksa kalender' }}
                </a>
                @if ($reservation->source === 'online' && $reservation->customer?->phone)
                    @php
                        $whatsappMessage = 'Halo '.$reservation->guest_name.', kami dari Wahyu Villa Canggu ingin mengonfirmasi reservasi #'.$reservation->id
                            .' ('.$reservation->check_in->locale('id')->translatedFormat('d F Y').' – '.$reservation->check_out->locale('id')->translatedFormat('d F Y').').';
                        $whatsappUrl = $reservation->customer->whatsappUrl($whatsappMessage);
                    @endphp
                    @if ($whatsappUrl !== null)
                        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer"
                            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white transition-colors hover:bg-emerald-800">
                            Konfirmasi via WhatsApp
                        </a>
                    @endif
                @endif
            </div>
        </section>

        @if ($reservation->source === 'offline' && $reservation->status === \App\Enums\ReservationStatus::Confirmed)
            @if ($reservation->check_in->toDateString() >= today(config('app.villa_timezone'))->toDateString())
                @include('admin.reservations.offline-correction')
            @else
                <p class="max-w-3xl text-sm text-villa-muted">Batas koreksi dan pembatalan reservasi offline sudah lewat. Perubahan tersedia hingga hari check-in (WITA).</p>
            @endif
        @endif
    </div>
</x-layouts.dashboard>
