@php
    $maintenanceErrors = $errors->getBag('maintenance');
@endphp

<section id="perbaikan" aria-labelledby="judul-perbaikan" class="flex min-w-0 scroll-mt-6 flex-col gap-4">
    <header>
        <h2 id="judul-perbaikan" class="text-xl font-bold">Perbaikan kamar</h2>
        <p class="mt-1 max-w-[70ch] text-sm leading-relaxed text-villa-muted">Untuk menutup kamar pada malam tanggal 10 dan 11, isi tanggal mulai 10 dan tanggal tersedia kembali 12. Tamu bisa check-in pada tanggal 12.</p>
    </header>

    @if (session('maintenance_status'))
        <p role="status" class="rounded-lg bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('maintenance_status') }}</p>
    @endif
    @if ($maintenanceErrors->any())
        <ul role="alert" class="list-inside list-disc rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            @foreach ($maintenanceErrors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    @endif

    @if ($units->isNotEmpty())
        <form method="POST" action="{{ route('admin.room-blocks.store') }}"
            class="grid min-w-0 items-end gap-4 rounded-2xl border border-villa-line bg-villa-card p-4 sm:grid-cols-2 sm:p-5 xl:grid-cols-3">
            @csrf
            <label class="block min-w-0 text-sm font-semibold sm:col-span-2 xl:col-span-1">Kamar
                <select name="room_id" required class="{{ $inputClass }} mt-1.5 font-normal" @if ($maintenanceErrors->has('room_id')) aria-invalid="true" @endif>
                    <option value="">Pilih kamar</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}" @selected(old('room_id') == $unit->id)>{{ $unit->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block min-w-0 text-sm font-semibold">Mulai perbaikan
                <input type="date" name="starts_on" required min="{{ $today }}" class="{{ $inputClass }} mt-1.5 font-normal"
                    value="{{ is_string(old('starts_on')) ? old('starts_on') : '' }}"
                    @if ($maintenanceErrors->has('starts_on')) aria-invalid="true" @endif>
            </label>
            <label class="block min-w-0 text-sm font-semibold">Tersedia kembali
                <input type="date" name="ends_on" required min="{{ $today }}" class="{{ $inputClass }} mt-1.5 font-normal"
                    value="{{ is_string(old('ends_on')) ? old('ends_on') : '' }}"
                    @if ($maintenanceErrors->has('ends_on')) aria-invalid="true" @endif>
            </label>
            <label class="block min-w-0 text-sm font-semibold sm:col-span-2">Alasan perbaikan
                <input type="text" name="reason" required maxlength="255" class="{{ $inputClass }} mt-1.5 font-normal"
                    value="{{ is_string(old('reason')) ? old('reason') : '' }}" placeholder="Misalnya, penggantian AC"
                    @if ($maintenanceErrors->has('reason')) aria-invalid="true" @endif>
            </label>
            <button type="submit" class="{{ $buttonClass }} sm:w-fit xl:w-full">Blok tanggal</button>
        </form>
    @endif

    <div class="rounded-2xl border border-villa-line bg-villa-card p-4 sm:p-5">
        <h3 class="text-base font-bold">Jadwal perbaikan · {{ $monthLabel }}</h3>
        <ul class="mt-3 divide-y divide-villa-line">
            @forelse ($maintenanceBlocks as $block)
                <li class="flex flex-col gap-3 py-4 text-sm lg:flex-row lg:items-start lg:justify-between">
                    <div class="min-w-0 wrap-anywhere">
                        <h4 class="font-semibold text-villa-ink">{{ $block->unit->name }}</h4>
                        <p class="mt-1 text-villa-muted">Mulai {{ $block->starts_on->format('d/m/Y') }} · Tersedia kembali {{ $block->ends_on->format('d/m/Y') }}</p>
                        <p class="mt-2 text-villa-ink">{{ $block->reason }}</p>
                    </div>
                    @if ($block->ends_on->toDateString() > $today)
                        <details class="w-full lg:max-w-xs">
                            <summary class="villa-btn-secondary w-fit cursor-pointer lg:ml-auto">Buka blokir</summary>
                            <form method="POST" action="{{ route('admin.room-blocks.destroy', $block) }}" class="mt-3 flex flex-col gap-3">
                                @csrf
                                @method('DELETE')
                                <label class="flex cursor-pointer items-start gap-2 text-sm leading-relaxed">
                                    <input type="checkbox" name="confirm" value="1" required class="mt-1 size-4 shrink-0 accent-villa-accent">
                                    <span>Saya memastikan {{ $block->unit->name }} sudah siap dipesan untuk periode ini.</span>
                                </label>
                                <button type="submit" class="villa-btn-primary">Konfirmasi buka blokir</button>
                            </form>
                        </details>
                    @else
                        <span class="text-villa-muted">Selesai</span>
                    @endif
                </li>
            @empty
                <li class="py-3 text-sm text-villa-muted">Belum ada perbaikan pada bulan ini.</li>
            @endforelse
        </ul>
    </div>
</section>
