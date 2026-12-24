<form method="POST" action="{{ route('language.update') }}" class="relative inline-flex shrink-0 items-center">
    @csrf
    <label for="language-select-{{ $uid = uniqid() }}" class="sr-only">{{ __('Pilih bahasa') }}</label>
    <x-icon name="globe" class="pointer-events-none absolute left-2.5 size-4 text-villa-muted" />
    <select id="language-select-{{ $uid }}" name="language" onchange="this.form.submit()"
        class="min-h-10 cursor-pointer appearance-none rounded-lg border border-villa-line bg-villa-card py-1.5 pr-7 pl-8 text-xs font-semibold text-villa-ink transition-colors hover:border-villa-accent/60 focus:border-villa-accent">
        @foreach (['id' => 'ID', 'en' => 'EN'] as $code => $label)
            <option value="{{ $code }}" lang="{{ $code }}" @selected(app()->getLocale() === $code)>{{ $label }}</option>
        @endforeach
    </select>
    <svg aria-hidden="true" class="pointer-events-none absolute right-2 size-3.5 text-villa-muted" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="m4 6 4 4 4-4" />
    </svg>
</form>
