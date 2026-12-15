<x-layouts.authentication title="Masuk">
    <h1 id="auth-title"
        class="villa-serif mb-7 text-[clamp(2.65rem,6vw,4rem)] leading-[1.02] font-bold tracking-tight sm:mb-9">
        Masuk ke akun
    </h1>

    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-4">
        @csrf

        <x-auth-field name="email" label="Email" type="email" autocomplete="username" :value="old('email')" />
        <x-auth-field name="password" label="Kata sandi" type="password" autocomplete="current-password" />

        <label for="remember"
            class="flex min-h-11 w-fit cursor-pointer items-center gap-2.5 pr-2 text-sm text-villa-muted">
            <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))
                class="size-[1.125rem] cursor-pointer accent-villa-accent">
            Ingat saya
        </label>

        <button type="submit"
            class="min-h-12 w-full cursor-pointer rounded-lg bg-villa-accent px-5 py-3 text-sm font-semibold text-white transition-colors hover:bg-villa-dark active:bg-[#2c1c14]">
            Masuk
        </button>
    </form>

    <p class="mt-6 border-t border-villa-line pt-5 text-sm text-villa-muted">
        Belum punya akun?
        <a href="{{ route('register') }}"
            class="font-semibold text-villa-accent underline underline-offset-4 hover:decoration-2">
            Daftar akun
        </a>
    </p>
</x-layouts.authentication>