<div>
    <label for="name" class="block text-sm font-semibold text-villa-ink">Nama kamar</label>
    <input id="name" name="name" value="{{ old('name', $unit?->name) }}" maxlength="255" required class="{{ $inputClass }}">
    <x-input-error :messages="$errors->get('name')" />
</div>

<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="capacity" class="block text-sm font-semibold text-villa-ink">Kapasitas tamu</label>
        <input id="capacity" name="capacity" type="number" min="1" max="65535" inputmode="numeric" @required($unit === null)
            value="{{ old('capacity', $unit?->capacity) }}" class="{{ $inputClass }}">
        <x-input-error :messages="$errors->get('capacity')" />
    </div>

    <div>
        <label for="nightly_rate" class="block text-sm font-semibold text-villa-ink">Tarif per malam (Rp)</label>
        <input id="nightly_rate" name="nightly_rate" type="number" min="{{ $unit === null ? 1 : 0 }}" step="1" max="2147483647" inputmode="numeric" @required($unit === null)
            value="{{ old('nightly_rate', $unit?->nightly_rate) }}" class="{{ $inputClass }}">
        <x-input-error :messages="$errors->get('nightly_rate')" />
    </div>
</div>

<div>
    <label for="description" class="block text-sm font-semibold text-villa-ink">Deskripsi</label>
    <textarea id="description" name="description" rows="4" maxlength="3000" class="{{ $inputClass }}">{{ old('description', $unit?->description) }}</textarea>
    <x-input-error :messages="$errors->get('description')" />
</div>

<div>
    <label for="facilities" class="block text-sm font-semibold text-villa-ink">Fasilitas</label>
    <textarea id="facilities" name="facilities" rows="4" maxlength="2000" class="{{ $inputClass }}">{{ old('facilities', $unit?->facilities) }}</textarea>
    <x-input-error :messages="$errors->get('facilities')" />
</div>

<div>
    <label for="photo" class="block text-sm font-semibold text-villa-ink">Foto kamar</label>
    @if ($photoUrl = $unit?->photoUrl())
        <img src="{{ $photoUrl }}" alt="Foto {{ $unit?->name }} saat ini"
            class="mt-2 aspect-video w-full max-w-xs rounded-lg border border-villa-line object-cover">
    @endif
    <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="photo-help" class="{{ $inputClass }}">
    <p id="photo-help" class="mt-1.5 text-[13px] text-villa-muted">JPG, PNG, atau WebP. Maksimal 2 MB.</p>
    <x-input-error :messages="$errors->get('photo')" />
</div>
