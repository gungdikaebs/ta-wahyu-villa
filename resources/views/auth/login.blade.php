<x-layouts.authentication title="Masuk">
    <header class="mb-8">
        <p class="text-[13px] font-medium text-villa-muted">Wahyu Villa Canggu</p>
        <h1 id="auth-title"
            class="villa-serif mt-2 text-[clamp(2.25rem,4vw,3.15rem)] leading-[1.06] font-bold tracking-[-0.03em] text-villa-dark">
            {{ __('Masuk ke akun') }}
        </h1>
    </header>

    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-5">
        @csrf

        <x-auth-field name="email" label="Email" type="email" autocomplete="username" :value="old('email')" />
        <x-auth-field name="password" label="Kata sandi" type="password" autocomplete="current-password" />

        <label for="remember"
            class="flex min-h-11 w-fit cursor-pointer items-center gap-2.5 pr-2 text-sm text-villa-muted transition-colors hover:text-villa-ink">
            <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))
                class="size-[1.125rem] cursor-pointer rounded accent-villa-accent">
            <span>{{ __('Ingat saya') }}</span>
        </label>

        <button type="submit"
            class="min-h-12 w-full cursor-pointer rounded-lg bg-villa-accent px-5 py-3 text-base font-semibold text-white transition-all hover:bg-villa-dark motion-safe:hover:-translate-y-0.5 motion-safe:active:translate-y-px motion-safe:active:scale-[0.985]">
            {{ __('Masuk') }}
        </button>
    </form>

    <p class="mt-7 border-t border-villa-line pt-5 text-sm text-villa-muted">
        {{ __('Belum punya akun?') }}
        <a href="{{ route('register') }}"
            class="font-semibold text-villa-accent underline decoration-villa-accent/40 underline-offset-4 transition-colors hover:decoration-villa-accent">
            {{ __('Daftar akun') }}
        </a>
    </p>
</x-layouts.authentication>
