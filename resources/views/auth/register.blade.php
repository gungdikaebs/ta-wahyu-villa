<x-layouts.authentication title="Daftar">
    <header class="mb-6 sm:mb-7">
        <h1 id="auth-title" class="villa-serif text-[clamp(2.65rem,6vw,4rem)] leading-[1.02] font-bold tracking-tight">
            {{ __('Buat akun') }}
        </h1>
        <p class="mt-2 text-sm leading-relaxed text-villa-muted">{{ __('Pendaftaran untuk akun pelanggan villa.') }}</p>
    </header>

    <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-4">
        @csrf

        <x-auth-field name="name" label="Nama lengkap" autocomplete="name" :value="old('name')" />
        <x-auth-field name="email" label="Email" type="email" autocomplete="username" :value="old('email')" />
        <div>
            <label for="phone" class="mb-2 block text-sm font-medium text-villa-ink">{{ __('Nomor handphone (WhatsApp)') }}</label>
            @php
                $rawPhone = (string) old('phone');
                $displayPhone = str_starts_with($rawPhone, '62') ? substr($rawPhone, 2) : $rawPhone;
            @endphp
            <div class="flex min-h-12 overflow-hidden rounded-lg border bg-white transition-colors focus-within:border-villa-accent {{ $errors->has('phone') ? 'border-rose-700' : 'border-villa-line hover:border-villa-accent/55' }}">
                <span aria-hidden="true" class="flex shrink-0 items-center border-r border-villa-line bg-villa-tint px-3.5 text-sm font-semibold tabular-nums text-villa-muted">
                    62
                </span>
                <input id="phone" name="phone" type="tel" inputmode="numeric" maxlength="20" autocomplete="tel-national"
                    placeholder="81234567890" value="{{ $displayPhone }}"
                    @if ($errors->has('phone')) aria-invalid="true" aria-describedby="phone-error" @endif
                    class="block w-full min-w-0 bg-white px-3.5 py-2.5 text-base tabular-nums text-villa-ink focus:outline-none">
            </div>
            <x-input-error :messages="$errors->get('phone')" id="phone-error" role="alert" />
        </div>
        <x-auth-field name="password" label="Kata sandi" type="password" autocomplete="new-password" />
        <x-auth-field name="password_confirmation" label="Konfirmasi kata sandi" type="password" autocomplete="new-password" />

        <button type="submit"
            class="mt-1 min-h-12 w-full cursor-pointer rounded-lg bg-villa-accent px-5 py-3 text-sm font-semibold text-white transition-colors hover:bg-villa-dark active:bg-[#2c1c14]">
            {{ __('Daftar') }}
        </button>
    </form>

    <p class="mt-6 border-t border-villa-line pt-5 text-sm text-villa-muted">
        {{ __('Sudah punya akun?') }}
        <a href="{{ route('login') }}" class="font-semibold text-villa-accent underline underline-offset-4 hover:decoration-2">
            {{ __('Masuk') }}
        </a>
    </p>
</x-layouts.authentication>
