@php
    $today = today(config('app.villa_timezone'))->toDateString();
    $inputClass = 'block min-h-12 w-full min-w-0 rounded-lg border border-villa-line bg-white px-3.5 py-2 text-base text-villa-ink transition-colors hover:border-villa-accent/60 focus:border-villa-accent sm:text-sm';
    $editing = old('offline_action') === 'update' && old('version') === (string) $reservation->schedule_version;
    $selectedUnits = $editing ? (array) old('unit_ids', []) : $reservation->units->modelKeys();
@endphp

<section id="koreksi-offline" aria-labelledby="offline-edit-heading" class="max-w-3xl scroll-mt-24 rounded-2xl border border-villa-line bg-villa-card p-4 sm:p-6">
    <h2 id="offline-edit-heading" class="text-lg font-semibold text-villa-ink">Koreksi reservasi offline</h2>
    <p class="mt-1 text-sm leading-relaxed text-villa-muted">Periksa nama tamu, kamar, dan tanggal menginap. Jika jadwal baru bentrok, reservasi semula tetap berlaku.</p>

    <form method="POST" action="{{ route('admin.offline-reservations.update', $reservation) }}" class="mt-5 grid gap-4 sm:grid-cols-2">
        @csrf
        @method('PATCH')
        <input type="hidden" name="offline_action" value="update">
        <input type="hidden" name="version" value="{{ $reservation->schedule_version }}">

        <div class="min-w-0 sm:col-span-2">
            <label for="offline-guest" class="mb-1.5 block text-sm font-semibold">Nama tamu</label>
            <input id="offline-guest" name="guest_name" required maxlength="120" class="{{ $inputClass }}"
                value="{{ $editing && is_string(old('guest_name')) ? old('guest_name') : $reservation->guest_name }}"
                @error('guest_name') aria-invalid="true" aria-describedby="offline-guest-error" @enderror>
            <x-input-error id="offline-guest-error" :messages="$errors->get('guest_name')" />
        </div>

        <fieldset class="min-w-0 sm:col-span-2" @if ($errors->hasAny(['unit_ids', 'unit_ids.*'])) aria-describedby="offline-rooms-error" @endif>
            <legend class="mb-2 text-sm font-semibold">Kamar yang dipesan</legend>
            <div class="flex flex-wrap gap-2">
                @foreach ($units as $unit)
                    <label class="flex min-h-11 max-w-full cursor-pointer items-center gap-2 rounded-lg border border-villa-line px-3 text-sm has-checked:border-villa-accent has-checked:bg-villa-tint">
                        <input type="checkbox" name="unit_ids[]" value="{{ $unit->id }}" class="size-4 shrink-0 accent-villa-accent"
                            @checked(in_array($unit->id, $selectedUnits))>
                        <span class="wrap-anywhere">{{ $unit->name }}</span>
                    </label>
                @endforeach
            </div>
            <x-input-error id="offline-rooms-error" :messages="array_merge($errors->get('unit_ids'), ...array_values($errors->get('unit_ids.*')))" />
        </fieldset>

        @foreach (['check_in' => 'Check-in', 'check_out' => 'Check-out'] as $field => $label)
            <div class="min-w-0">
                <label for="offline-{{ $field }}" class="mb-1.5 block text-sm font-semibold">{{ $label }}</label>
                <input id="offline-{{ $field }}" name="{{ $field }}" type="date" min="{{ $today }}" required class="{{ $inputClass }}"
                    value="{{ $editing && is_string(old($field)) ? old($field) : $reservation->{$field}->toDateString() }}"
                    @error($field) aria-invalid="true" aria-describedby="offline-{{ $field }}-error" @enderror>
                <x-input-error :id="'offline-'.$field.'-error'" :messages="$errors->get($field)" />
            </div>
        @endforeach

        <div class="sm:col-span-2">
            <button type="submit" class="villa-btn-primary w-full sm:w-auto">Simpan perubahan</button>
        </div>
    </form>

    <details class="mt-6 border-t border-villa-line pt-4" @if (old('offline_action') === 'cancel') open @endif>
        <summary class="w-fit cursor-pointer py-2 text-sm font-semibold text-red-800">Batalkan reservasi offline</summary>
        <form method="POST" action="{{ route('admin.offline-reservations.cancel', $reservation) }}" class="mt-2 flex flex-col items-start gap-3">
            @csrf
            <input type="hidden" name="offline_action" value="cancel">
            <input type="hidden" name="version" value="{{ $reservation->schedule_version }}">
            <p class="text-sm leading-relaxed text-villa-muted">Pembatalan membuka kembali seluruh kamar di reservasi ini. Riwayat reservasi tetap tersimpan.</p>
            <label class="flex min-h-11 cursor-pointer items-start gap-2 py-2 text-sm text-villa-ink">
                <input type="checkbox" name="confirm" value="1" required class="mt-0.5 size-4 shrink-0 accent-villa-accent">
                Saya yakin ingin membatalkan reservasi #{{ $reservation->id }}.
            </label>
            <x-input-error :messages="$errors->get('confirm')" />
            <button type="submit" class="villa-btn-secondary text-red-800 hover:bg-red-50">Konfirmasi pembatalan</button>
        </form>
    </details>
</section>
