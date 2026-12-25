@php
    $editing = $destination->exists;
    $title = $editing ? 'Edit destinasi' : 'Tambah destinasi';
    $field = 'mt-2 block min-h-11 w-full rounded-lg border border-villa-line bg-villa-card px-3 py-2 text-base font-normal text-villa-ink focus:border-villa-accent';
@endphp

<x-layouts.dashboard :title="$title">
    <div class="max-w-4xl">
        <a href="{{ route('admin.destinations.index') }}" class="villa-link min-h-11 text-sm font-semibold text-villa-accent">← Destinasi wisata</a>
        <h1 class="mt-2 text-2xl font-bold">{{ $title }}</h1>
        <form method="POST" action="{{ $editing ? route('admin.destinations.update', $destination) : route('admin.destinations.store') }}"
            enctype="multipart/form-data" class="mt-6 flex flex-col gap-6 rounded-2xl border border-villa-line bg-villa-card p-5 sm:p-8">
            @csrf
            @if ($editing)
                @method('PATCH')
            @endif
            <div class="grid gap-6 md:grid-cols-2">
                @foreach (['id' => 'Bahasa Indonesia', 'en' => 'English'] as $code => $language)
                    <fieldset class="min-w-0">
                        <legend class="mb-4 text-lg font-semibold text-villa-accent">{{ $language }}</legend>
                        <label class="block text-sm font-semibold">Nama destinasi
                            <input required maxlength="255" lang="{{ $code }}" name="name_{{ $code }}" value="{{ old('name_'.$code, $destination->{'name_'.$code}) }}" class="{{ $field }}">
                        </label>
                        <x-input-error :messages="$errors->get('name_'.$code)" />
                        <label class="mt-4 block text-sm font-semibold">Deskripsi
                            <textarea required maxlength="1500" rows="5" lang="{{ $code }}" name="description_{{ $code }}" class="{{ $field }}">{{ old('description_'.$code, $destination->{'description_'.$code}) }}</textarea>
                        </label>
                        <x-input-error :messages="$errors->get('description_'.$code)" />
                    </fieldset>
                @endforeach
            </div>
            <div class="grid gap-5 border-t border-villa-line pt-5 sm:grid-cols-2">
                <div>
                    <label for="distance" class="text-sm font-semibold">Jarak dari villa (opsional)</label>
                    <div class="flex gap-2">
                        <input id="distance" name="distance" inputmode="decimal" value="{{ old('distance', $destination->distance_m) }}" placeholder="300" class="{{ $field }}">
                        <select name="distance_unit" aria-label="Satuan jarak" class="{{ $field }} max-w-24">
                            @foreach (['m', 'km'] as $unit)
                                <option @selected(old('distance_unit', 'm') === $unit)>{{ $unit }}</option>
                            @endforeach
                        </select>
                    </div>
                    <p class="mt-2 text-sm text-villa-muted">Contoh 300 m atau 1,5 km. Kosongkan jika jarak belum diketahui.</p>
                    <x-input-error :messages="$errors->get('distance')" />
                    <x-input-error :messages="$errors->get('distance_unit')" />
                </div>
                <div>
                    <label class="block text-sm font-semibold">Urutan tampil
                        <input type="number" name="position" min="1" max="9999" required value="{{ old('position', $destination->position ?? 1) }}" class="{{ $field }}">
                    </label>
                    <x-input-error :messages="$errors->get('position')" />
                </div>
                <div>
                    <label class="block text-sm font-semibold">Foto destinasi
                        <input name="photo" type="file" accept="image/jpeg,image/png,image/webp" @required(!$editing) class="{{ $field }}">
                    </label>
                    <p class="mt-2 text-sm text-villa-muted">JPG, PNG, atau WebP hingga 2 MB.</p>
                    <x-input-error :messages="$errors->get('photo')" />
                    @if ($editing)
                        <img src="{{ $destination->photoUrl() }}" alt="Foto saat ini" class="mt-3 h-28 w-48 rounded-xl object-cover">
                    @endif
                </div>
                <div>
                    <label class="block text-sm font-semibold">Visibilitas
                        <select name="is_visible" class="{{ $field }}">
                            <option value="1" @selected(old('is_visible', $destination->is_visible ?? true))>Tampilkan di situs</option>
                            <option value="0" @selected(! old('is_visible', $destination->is_visible ?? true))>Sembunyikan</option>
                        </select>
                    </label>
                    <x-input-error :messages="$errors->get('is_visible')" />
                </div>
            </div>
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="villa-btn-primary">Simpan destinasi</button>
                <a href="{{ route('admin.destinations.index') }}" class="villa-btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
