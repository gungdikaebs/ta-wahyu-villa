@props(['name', 'label', 'type' => 'text'])

@php($invalid = $errors->has($name))

<div>
    <label for="{{ $name }}" class="mb-1.5 block text-sm font-semibold text-villa-ink">{{ $label }}</label>

    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        required
        @if ($invalid)
            aria-invalid="true"
            aria-describedby="{{ $name }}-error"
        @endif
        {{ $attributes->class([
            'block min-h-12 w-full rounded-lg border bg-villa-card px-3.5 py-2 text-base text-villa-ink focus:border-villa-accent',
            'border-[#9b836f]' => ! $invalid,
            'border-rose-700' => $invalid,
        ]) }}
    >

    <x-input-error :messages="$errors->get($name)" :id="$name . '-error'" role="alert" />
</div>
