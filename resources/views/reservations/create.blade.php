@php
    $hasDates = $checkIn !== null && $checkOut !== null;
    $oldDate = fn (string $field, ?string $value): ?string => $hasDates ? $value : (is_string(old($field)) ? old($field) : $value);
    $oldGuests = $hasDates ? $guests : (is_scalar(old('guests')) ? old('guests') : $guests);
    $inputClass = 'min-h-11 w-full rounded-lg border border-villa-line bg-villa-card px-3 py-2 text-sm text-villa-ink';
    $eligibleRooms = $units->filter(fn ($unit) => !isset($unavailable[$unit->id]) && $unit->nightly_rate > 0 && ($guests === null || $unit->capacity !== null));
    $nights = $hasDates ? (int) \Carbon\CarbonImmutable::parse($checkIn)->diffInDays(\Carbon\CarbonImmutable::parse($checkOut)) : 0;
    $selectedAmount = $eligibleRooms->whereIn('id', (array) old('unit_ids', []))->sum('nightly_rate') * $nights;
    $canBook = $eligibleRooms->isNotEmpty() && ($guests === null || $eligibleRooms->sum('capacity') >= $guests);
@endphp

<x-layouts.dashboard title="Ajukan Reservasi">
    <div class="mx-auto flex max-w-4xl flex-col gap-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <a href="{{ route('availability.index', array_filter(['check_in' => $checkIn, 'check_out' => $checkOut, 'guests' => $guests])) }}"
                    class="villa-link min-h-11 text-sm font-semibold text-villa-accent">
                    <span aria-hidden="true">←</span> {{ __('Kalender ketersediaan') }}
                </a>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-villa-ink sm:text-[1.75rem]">{{ __('Ajukan Reservasi') }}</h1>
                <p class="mt-1.5 max-w-xl text-sm leading-relaxed text-villa-muted">
                    {{ __('Pilih tanggal menginap dan satu atau beberapa kamar di Wahyu Villa Canggu.') }}
                </p>
            </div>
            <a href="{{ route('reservations.index') }}" class="villa-btn-secondary">{{ __('Reservasi saya') }}</a>
        </header>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <p class="font-semibold">{{ __('Periksa kembali pengajuan Anda.') }}</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ __($error) }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section aria-labelledby="stay-heading" class="rounded-2xl border border-villa-line bg-villa-card">
            <div class="border-b border-villa-line px-4 py-4 sm:px-6">
                <h2 id="stay-heading" class="text-lg font-semibold text-villa-ink">{{ __('Tanggal menginap') }}</h2>
                <p class="mt-1 text-sm text-villa-muted">{{ __('Semua tanggal mengikuti waktu Bali. Jika tanggal atau jumlah tamu berubah, klik Cek tanggal terlebih dahulu.') }}</p>
            </div>
            <form data-booking-dates method="GET" action="{{ route('reservations.create') }}" class="grid items-end gap-4 p-4 sm:grid-cols-2 sm:p-6 lg:grid-cols-[1fr_1fr_1fr_auto]">
                <div>
                    <label for="booking-check-in" class="mb-1.5 block text-sm font-semibold">Check-in</label>
                    <input id="booking-check-in" name="check_in" type="date" min="{{ $today }}" required
                        value="{{ $oldDate('check_in', $checkIn) }}" class="{{ $inputClass }}" @error('check_in') aria-invalid="true" @enderror>
                </div>
                <div>
                    <label for="booking-check-out" class="mb-1.5 block text-sm font-semibold">Check-out</label>
                    <input id="booking-check-out" name="check_out" type="date" min="{{ $today }}" required
                        value="{{ $oldDate('check_out', $checkOut) }}" class="{{ $inputClass }}" @error('check_out') aria-invalid="true" @enderror>
                </div>
                <div>
                    <label for="booking-guests" class="mb-1.5 block text-sm font-semibold">{{ __('Jumlah tamu (opsional)') }}</label>
                    <input id="booking-guests" name="guests" type="number" min="1" max="20"
                        value="{{ $oldGuests }}" placeholder="{{ __('Jumlah tamu') }}" class="{{ $inputClass }}" @error('guests') aria-invalid="true" @enderror>
                </div>
                <button type="submit" class="villa-btn-primary">
                    <x-icon name="search" class="size-4" /> {{ __('Cek tanggal') }}
                </button>
            </form>
        </section>

        @if ($hasDates)
            <form data-booking-request method="POST" action="{{ route('reservations.store') }}" class="flex flex-col gap-5">
                @csrf
                <input type="hidden" name="check_in" value="{{ $checkIn }}">
                <input type="hidden" name="check_out" value="{{ $checkOut }}">
                @if ($guests !== null)
                    <input type="hidden" name="guests" value="{{ $guests }}">
                @endif

                <fieldset class="min-w-0 rounded-2xl border border-villa-line bg-villa-card p-4 sm:p-6">
                    <legend class="px-2 text-lg font-semibold text-villa-ink">{{ __('Pilih kamar') }}</legend>
                    <p class="mb-4 text-sm leading-relaxed text-villa-muted">
                        {{ __('Ketersediaan untuk') }} {{ $checkIn }} {{ __('sampai') }} {{ $checkOut }}{{ $guests !== null ? ', '.$guests.__(' tamu') : '' }}.
                        {{ __('Jika kapasitas satu kamar kurang, Anda dapat memesan beberapa kamar selama kapasitas total mencukupi.') }}
                    </p>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @forelse ($units as $unit)
                            @php
                                $occupied = isset($unavailable[$unit->id]);
                                $capacityUnknown = $guests !== null && $unit->capacity === null;
                                $rateUnknown = $unit->nightly_rate === null || $unit->nightly_rate <= 0;
                                $disabled = $occupied || $capacityUnknown || $rateUnknown || !$canBook;
                            @endphp
                            <label @class([
                                'flex items-start gap-3 rounded-xl border border-villa-line p-4',
                                'cursor-pointer hover:border-villa-accent' => !$disabled,
                                'cursor-not-allowed bg-villa-tint' => $disabled,
                            ])>
                                <input type="checkbox" name="unit_ids[]" value="{{ $unit->id }}"
                                    class="mt-0.5 size-5 shrink-0 accent-villa-accent"
                                    data-booking-room-amount="{{ $rateUnknown ? 0 : $unit->nightly_rate * $nights }}"
                                    @checked(!$disabled && in_array($unit->id, (array) old('unit_ids', [])))
                                    @disabled($disabled)>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-semibold text-villa-ink">{{ $unit->name }}</span>
                                    <span class="mt-1 block text-sm text-villa-muted">
                                        {{ $unit->capacity === null ? __('Kapasitas belum diatur') : __('Kapasitas ').$unit->capacity.__(' tamu') }}
                                    </span>
                                    @if (!$rateUnknown)
                                        <span class="mt-2 block text-base font-semibold tabular-nums text-villa-ink">Rp {{ number_format($unit->nightly_rate, 0, ',', '.') }} <span class="text-xs font-normal text-villa-muted">{{ __('/ malam') }}</span></span>
                                        <span class="mt-0.5 block text-xs text-villa-muted">Rp {{ number_format($unit->nightly_rate * $nights, 0, ',', '.') }} {{ __('untuk') }} {{ $nights }} {{ __('malam') }}</span>
                                    @endif
                                    @if ($occupied)
                                        <span class="mt-3 inline-flex rounded-md bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-900">{{ __('Terisi') }}</span>
                                    @elseif ($capacityUnknown)
                                        <span class="mt-3 inline-flex rounded-md bg-stone-200 px-2.5 py-1 text-xs font-semibold text-stone-700">{{ __('Kapasitas belum tersedia') }}</span>
                                    @elseif ($rateUnknown)
                                        <span class="mt-3 inline-flex rounded-md bg-stone-200 px-2.5 py-1 text-xs font-semibold text-stone-700">{{ __('Tarif belum tersedia') }}</span>
                                    @else
                                        <span class="mt-3 inline-flex rounded-md bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-900">{{ __('Tersedia') }}</span>
                                    @endif
                                </span>
                            </label>
                        @empty
                            <p class="text-sm text-villa-muted">{{ __('Data kamar belum tersedia.') }}</p>
                        @endforelse
                    </div>
                    @if (!$canBook)
                        <p role="status" class="mt-4 text-sm text-villa-muted">
                            {{ __('Tidak ada pilihan kamar dengan tarif dan ketersediaan yang memenuhi kebutuhan menginap. Silakan periksa kembali tanggal atau jumlah tamu.') }}
                        </p>
                    @endif
                </fieldset>

                <section aria-labelledby="booking-summary-heading" class="rounded-2xl border border-villa-line bg-villa-card p-4 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 id="booking-summary-heading" class="text-lg font-semibold text-villa-ink">{{ __('Estimasi pembayaran') }}</h2>
                            <p class="mt-1 text-sm text-villa-muted">{{ __('Tarif kamar terpilih') }} × {{ $nights }} {{ __('malam') }}</p>
                        </div>
                        <p data-booking-total aria-live="polite" class="text-2xl font-bold tabular-nums text-villa-ink">
                            Rp {{ number_format($selectedAmount, 0, ',', '.') }}
                        </p>
                    </div>
                    <p class="mt-3 border-t border-villa-line pt-3 text-sm leading-relaxed text-villa-muted">
                        {{ __('Pembayaran lunas 100% melalui Midtrans Sandbox tersedia setelah admin menyetujui reservasi. Selesaikan pembayaran dalam 2 jam sejak persetujuan. Nilai tagihan dihitung ulang oleh sistem saat pengajuan.') }}
                    </p>
                </section>

                <div class="flex flex-col gap-4 rounded-2xl border border-villa-line bg-villa-card p-4 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                    <div class="max-w-lg">
                        <p class="font-semibold text-villa-ink">{{ __('Menunggu konfirmasi admin') }}</p>
                        <p class="mt-1 text-sm font-medium text-villa-ink">{{ $checkIn }} – {{ $checkOut }}{{ $guests !== null ? ' · '.$guests.__(' tamu') : '' }}</p>
                        <p data-booking-refresh-notice role="status" class="mt-2 hidden text-sm font-semibold text-amber-800">{{ __('Tanggal atau jumlah tamu berubah. Klik Cek tanggal untuk memperbarui pilihan kamar.') }}</p>
                        <p class="mt-1 text-sm leading-relaxed text-villa-muted">
                            {{ __('Kamar baru dikunci setelah admin menyetujui reservasi. Ketersediaan akan diperiksa ulang saat pengajuan dan persetujuan.') }}
                        </p>
                        <p class="mt-2 text-sm font-medium text-villa-ink">
                            {{ __('Pembatalan mandiri diperbolehkan hingga H-3 sebelum check-in, pukul 23.59 WITA.') }}
                        </p>
                    </div>
                    <button data-booking-submit type="submit" class="villa-btn-primary shrink-0 disabled:cursor-not-allowed disabled:opacity-50" @disabled(!$canBook)>
                        {{ __('Ajukan reservasi') }} <x-icon name="arrow-right" class="size-4" />
                    </button>
                </div>
            </form>
        @else
            <div class="rounded-2xl border border-villa-line bg-villa-card p-5 text-sm text-villa-muted">
                {{ __('Tentukan tanggal menginap dan klik Cek tanggal untuk melihat kamar yang tersedia.') }}
            </div>
        @endif
    </div>
</x-layouts.dashboard>
