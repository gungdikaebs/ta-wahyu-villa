<x-layouts.dashboard title="Detail Reservasi">
    <div class="flex flex-col gap-6">
        <header>
            <a href="{{ route('reservations.index') }}" class="villa-link min-h-11 text-sm font-semibold text-villa-accent">
                <span aria-hidden="true">←</span> {{ __('Kembali ke reservasi saya') }}
            </a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-villa-ink sm:text-[1.75rem]">{{ __('Reservasi') }} #{{ $reservation->id }}</h1>
        </header>


        @if (session('status'))
            <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ __(session('status')) }}</p>
        @endif

        @if ($errors->any())
            <div role="alert" class="max-w-3xl rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ __($error) }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($reservation->stayReview || $canFeedback)
            @include('reservations.stay-review', ['review' => $reservation->stayReview])
        @endif

        <section aria-labelledby="status-heading" class="max-w-3xl rounded-2xl border border-villa-line bg-villa-card p-4 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="status-heading" class="text-lg font-semibold">{{ __('Status reservasi') }}</h2>
                <x-reservation-status :status="$reservation->status" />
            </div>
            <p class="mt-2 text-sm leading-relaxed text-villa-muted">
                @switch($reservation->status)
                    @case(\App\Enums\ReservationStatus::Pending)
                        {{ __('Pengajuan Anda sedang menunggu keputusan admin. Kamar belum terkunci.') }}
                        @break
                    @case(\App\Enums\ReservationStatus::Confirmed)
                        {{ __('Pengajuan telah disetujui admin. Kamar telah dialokasikan untuk tanggal menginap Anda.') }}
                        @break
                    @case(\App\Enums\ReservationStatus::Rejected)
                        {{ __('Pengajuan reservasi ditolak. Anda dapat memilih tanggal lain untuk mengajukan reservasi baru.') }}
                        @break
                    @case(\App\Enums\ReservationStatus::Cancelled)
                        {{ __('Reservasi dibatalkan dan tidak lagi memengaruhi ketersediaan kamar.') }}
                        @break
                @endswitch
            </p>
        </section>

        <x-payment-details :reservation="$reservation" />

        <section aria-labelledby="reservation-detail-heading" class="max-w-3xl rounded-2xl border border-villa-line bg-villa-card">
            <h2 id="reservation-detail-heading" class="border-b border-villa-line px-4 py-4 text-lg font-semibold sm:px-6">{{ __('Informasi menginap') }}</h2>
            <dl class="grid gap-x-8 gap-y-5 p-4 sm:grid-cols-2 sm:p-6">
                <div>
                    <dt class="text-sm font-medium text-villa-muted">{{ __('Nama tamu') }}</dt>
                    <dd class="mt-1 wrap-anywhere">{{ $reservation->guest_name }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-villa-muted">{{ __('Jumlah tamu') }}</dt>
                    <dd class="mt-1">{{ $reservation->guests === null ? __('Tidak disebutkan') : $reservation->guests.__(' tamu') }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-villa-muted">Check-in</dt>
                    <dd class="mt-1"><time datetime="{{ $reservation->check_in->toDateString() }}">{{ $reservation->check_in->locale(app()->getLocale())->translatedFormat('d F Y') }}</time></dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-villa-muted">Check-out</dt>
                    <dd class="mt-1"><time datetime="{{ $reservation->check_out->toDateString() }}">{{ $reservation->check_out->locale(app()->getLocale())->translatedFormat('d F Y') }}</time></dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-villa-muted">{{ __('Jumlah malam') }}</dt>
                    <dd class="mt-1">{{ (int) $reservation->check_in->diffInDays($reservation->check_out) }} {{ __('malam') }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-villa-muted">{{ __('Kamar dipesan') }}</dt>
                    <dd class="mt-1">{{ $reservation->units->pluck('name')->join(', ') ?: __('Kamar belum tercatat') }}</dd>
                </div>
            </dl>
        </section>


        @if (in_array($reservation->status, [\App\Enums\ReservationStatus::Pending, \App\Enums\ReservationStatus::Confirmed], true))
            <section aria-labelledby="cancellation-heading" class="max-w-3xl rounded-2xl border border-villa-line bg-villa-card p-4 sm:p-6">
                <h2 id="cancellation-heading" class="text-lg font-semibold">{{ __('Pembatalan reservasi') }}</h2>
                <p class="mt-2 text-sm leading-relaxed text-villa-muted">
                    {{ __('Batas pembatalan mandiri adalah') }}
                    <time datetime="{{ $reservation->customerCancellationDeadline()->toDateString() }}" class="font-semibold text-villa-ink">{{ $reservation->customerCancellationDeadline()->locale(app()->getLocale())->translatedFormat('d F Y') }}</time>
                    {{ __('pukul 23.59 WITA (H-3 sebelum check-in).') }}
                </p>
                @if ($reservation->canBeCancelledByCustomer())
                    <details class="mt-4">
                        <summary class="villa-btn-secondary w-fit list-none text-red-800 hover:bg-red-50 [&::-webkit-details-marker]:hidden">{{ __('Batalkan reservasi') }}</summary>
                        <form method="POST" action="{{ route('reservations.cancel', $reservation) }}" class="mt-3 rounded-xl border border-red-200 bg-red-50 p-4">
                            @csrf
                            <p class="text-sm text-red-900">{{ __('Anda yakin ingin membatalkan reservasi ini? Pembatalan berlaku untuk seluruh kamar dalam reservasi. Jika pembayaran sudah lunas, admin akan menangani pengembalian penuh sesuai metode pembayaran.') }}</p>
                            <button type="submit" class="mt-3 inline-flex min-h-11 items-center justify-center rounded-lg bg-red-800 px-4 text-sm font-semibold text-white hover:bg-red-900">{{ __('Ya, batalkan reservasi') }}</button>
                        </form>
                    </details>
                @else
                    <p role="status" class="mt-3 rounded-lg bg-villa-tint px-3 py-2 text-sm text-villa-ink">{{ __('Batas pembatalan mandiri telah lewat. Hubungi admin villa jika membutuhkan bantuan.') }}</p>
                @endif
            </section>
        @endif
    </div>
</x-layouts.dashboard>
