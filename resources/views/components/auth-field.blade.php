@props(['name', 'label', 'type' => 'text', 'required' => true])

@php($invalid = $errors->has($name))

<div>
    <label for="{{ $name }}" class="mb-2 block text-sm font-medium text-villa-ink">{{ __($label) }}</label>

    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @required($required)
        @if ($invalid)
            aria-invalid="true"
            aria-describedby="{{ $name }}-error"
        @endif
        {{ $attributes->class([
            'block min-h-12 w-full rounded-lg border bg-white px-4 py-2.5 text-base text-villa-ink transition-colors focus:border-villa-accent',
            'border-villa-line hover:border-villa-accent/55' => ! $invalid,
            'border-rose-700' => $invalid,
        ]) }}
    >

    <x-input-error :messages="$errors->get($name)" :id="$name . '-error'" role="alert" />
</div>
