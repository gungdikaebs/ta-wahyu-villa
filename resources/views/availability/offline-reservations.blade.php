<section id="reservasi-offline" aria-labelledby="judul-reservasi-offline" class="flex scroll-mt-6 flex-col gap-4">
    @if (session('status'))
        <p role="status" class="rounded-lg bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ __(session('status')) }}</p>
    @endif

    <div>
        <h2 id="judul-reservasi-offline" class="text-xl font-bold">Tambah reservasi offline</h2>
        <p class="mt-1 text-sm text-villa-muted">Reservasi yang tersimpan langsung menutup tanggal menginap pada kalender.</p>
    </div>

    @if ($units->isEmpty())
        <p class="text-sm text-villa-muted">Form reservasi tersedia setelah data kamar tersedia.</p>
    @else
        <form method="POST" action="{{ route('admin.offline-reservations.store') }}"
            class="grid gap-4 rounded-2xl border border-villa-line bg-villa-card p-4 sm:p-5 lg:grid-cols-2">
            @csrf
            <div>
                <label for="guest-name" class="mb-1.5 block text-sm font-semibold">{{ __('Nama tamu') }}</label>
                <input id="guest-name" name="guest_name" required maxlength="120" value="{{ old('guest_name') }}"
                    class="{{ $inputClass }}"
                    @error('guest_name') aria-invalid="true" aria-describedby="guest-name-error" @enderror>
                @error('guest_name') <p id="guest-name-error" class="mt-1 text-sm text-red-700">{{ __($message) }}</p> @enderror
            </div>
            <fieldset @if ($errors->has('unit_ids') || $errors->has('unit_ids.*')) aria-describedby="offline-units-error" @endif>
                <legend class="mb-1.5 text-sm font-semibold">{{ __('Kamar yang dipesan') }}</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach ($units as $unit)
                        <label class="flex min-h-11 items-center gap-2 rounded-lg border border-villa-line px-3 text-sm">
                            <input type="checkbox" name="unit_ids[]" value="{{ $unit->id }}" class="size-4 accent-villa-accent"
                                @checked(in_array($unit->id, (array) old('unit_ids', [])))>
                            {{ $unit->name }}
                        </label>
                    @endforeach
                </div>
                @if ($errors->has('unit_ids') || $errors->has('unit_ids.*'))
                    <p id="offline-units-error" class="mt-1 text-sm text-red-700">{{ $errors->first('unit_ids') ?: $errors->first('unit_ids.*') }}</p>
                @endif
            </fieldset>
            <div>
                <label for="offline-check-in" class="mb-1.5 block text-sm font-semibold">Check-in</label>
                <input id="offline-check-in" name="check_in" type="date" min="{{ $today }}" required
                    value="{{ old('check_in') }}" class="{{ $inputClass }}"
                    @error('check_in') aria-invalid="true" aria-describedby="offline-check-in-error" @enderror>
                @error('check_in') <p id="offline-check-in-error" class="mt-1 text-sm text-red-700">{{ __($message) }}</p> @enderror
            </div>
            <div>
                <label for="offline-check-out" class="mb-1.5 block text-sm font-semibold">Check-out</label>
                <input id="offline-check-out" name="check_out" type="date" min="{{ $today }}" required
                    value="{{ old('check_out') }}" class="{{ $inputClass }}"
                    @error('check_out') aria-invalid="true" aria-describedby="offline-check-out-error" @enderror>
                @error('check_out') <p id="offline-check-out-error" class="mt-1 text-sm text-red-700">{{ __($message) }}</p> @enderror
            </div>
            <div class="lg:col-span-2">
                <button type="submit" class="{{ $buttonClass }} w-full sm:w-auto">Simpan reservasi</button>
            </div>
        </form>
    @endif

    <div class="rounded-2xl border border-villa-line bg-villa-card p-4 sm:p-5">
        <h3 class="text-base font-bold">Reservasi tercatat · {{ $monthLabel }}</h3>
        <ul class="mt-3 divide-y divide-villa-line">
            @forelse ($reservations as $reservation)
                <li class="flex flex-wrap justify-between gap-2 py-2.5 text-sm">
                    <a href="{{ route('admin.reservations.show', $reservation) }}"
                        class="font-semibold text-villa-accent hover:underline">{{ $reservation->guest_name }}</a>
                    <span class="text-villa-muted">{{ $reservation->units->pluck('name')->join(', ') }} · {{ $reservation->check_in->format('d/m/Y') }} hingga {{ $reservation->check_out->format('d/m/Y') }}</span>
                </li>
            @empty
                <li class="text-sm text-villa-muted">Belum ada reservasi pada bulan ini.</li>
            @endforelse
        </ul>
    </div>
</section>
