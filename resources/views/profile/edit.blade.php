@php
    $initials = collect(explode(' ', trim($user->name)))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $photoUrl = $user->photoUrl();
    $inputClass = 'mt-1.5 block min-h-12 w-full rounded-lg border border-villa-line bg-white px-4 py-2.5 text-base text-villa-ink transition-colors hover:border-villa-accent/55 focus:border-villa-accent';
@endphp

<x-layouts.dashboard :title="__('Profil saya')">
    <div class="flex max-w-3xl flex-col gap-8">
        <header>
            <p class="text-[13px] font-medium text-villa-muted">{{ __($user->role->label()) }}</p>
            <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-villa-ink sm:text-[1.75rem]">
                {{ __('Profil saya') }}
            </h1>
            <p class="mt-2 max-w-[60ch] text-base leading-relaxed text-villa-muted">
                {{ __('Perbarui nama, alamat email, foto profil, dan kata sandi akun Anda.') }}
            </p>
        </header>

        <section aria-labelledby="profile-info-heading" class="overflow-hidden rounded-2xl border border-villa-line bg-villa-card">
            <div class="border-b border-villa-line px-6 py-5">
                <h2 id="profile-info-heading" class="text-lg font-semibold tracking-tight text-villa-ink">
                    {{ __('Informasi profil') }}
                </h2>
                <p class="mt-0.5 text-sm text-villa-muted">
                    {{ __('Perubahan nama dan foto akan langsung tampil pada akun Anda.') }}
                </p>
            </div>

            <div class="p-6">
                @if (session('status'))
                    <p role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                        {{ session('status') }}
                    </p>
                @endif

                <div class="mb-6 flex flex-wrap items-center gap-5 border-b border-villa-line pb-6">
                    @if ($photoUrl !== null)
                        <img src="{{ $photoUrl }}" alt="{{ __('Foto profil') }} {{ $user->name }}"
                            class="size-20 shrink-0 rounded-full border border-villa-line object-cover">
                    @else
                        <span class="flex size-20 shrink-0 items-center justify-center rounded-full border border-villa-line bg-villa-tint text-xl font-semibold text-villa-accent">
                            {{ $initials !== '' ? $initials : 'U' }}
                        </span>
                    @endif

                    <div class="min-w-0 flex-1">
                        <p class="text-base font-semibold text-villa-ink">{{ $user->name }}</p>
                        <p class="truncate text-sm text-villa-muted">{{ $user->email }}</p>

                        @if ($photoUrl !== null)
                            <form method="POST" action="{{ route('profile.photo.destroy') }}" class="mt-3">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="villa-btn-secondary min-h-10 text-sm text-red-800 hover:bg-red-50">
                                    {{ __('Hapus foto') }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="flex flex-col gap-5">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="profile-photo" class="block text-sm font-medium text-villa-ink">{{ __('Foto profil') }}</label>
                        <input id="profile-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="profile-photo-help"
                            class="{{ $inputClass }} file:mr-4 file:cursor-pointer file:rounded-md file:border-0 file:bg-villa-tint file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-villa-accent">
                        <p id="profile-photo-help" class="mt-1.5 text-[13px] text-villa-muted">{{ __('JPG, PNG, atau WebP. Maksimal 2 MB.') }}</p>
                        <x-input-error :messages="$errors->get('photo')" />
                    </div>

                    <div>
                        <label for="profile-name" class="block text-sm font-medium text-villa-ink">{{ __('Nama lengkap') }}</label>
                        <input id="profile-name" name="name" type="text" required maxlength="255" autocomplete="name"
                            value="{{ old('name', $user->name) }}" class="{{ $inputClass }}"
                            @error('name') aria-invalid="true" @enderror>
                        <x-input-error :messages="$errors->get('name')" />
                    </div>

                    <div>
                        <label for="profile-email" class="block text-sm font-medium text-villa-ink">{{ __('Email') }}</label>
                        <input id="profile-email" name="email" type="email" required maxlength="255" autocomplete="email"
                            value="{{ old('email', $user->email) }}" class="{{ $inputClass }}"
                            @error('email') aria-invalid="true" @enderror>
                        <x-input-error :messages="$errors->get('email')" />
                    </div>

                    <div>
                        <label for="profile-phone" class="block text-sm font-medium text-villa-ink">{{ __('Nomor handphone (WhatsApp)') }}</label>
                        @php
                            $rawPhone = (string) old('phone', $user->phone);
                            $displayPhone = str_starts_with($rawPhone, '62') ? substr($rawPhone, 2) : $rawPhone;
                        @endphp
                        <div class="mt-1.5 flex min-h-12 overflow-hidden rounded-lg border border-villa-line bg-white transition-colors hover:border-villa-accent/55 focus-within:border-villa-accent @error('phone') border-rose-700 @enderror">
                            <span aria-hidden="true" class="flex shrink-0 items-center border-r border-villa-line bg-villa-tint px-3.5 text-sm font-semibold tabular-nums text-villa-muted">
                                62
                            </span>
                            <input id="profile-phone" name="phone" type="tel" inputmode="numeric" maxlength="20" autocomplete="tel-national"
                                placeholder="81234567890" aria-describedby="profile-phone-help"
                                value="{{ $displayPhone }}"
                                class="block w-full min-w-0 bg-white px-3.5 py-2.5 text-base tabular-nums text-villa-ink focus:outline-none"
                                @error('phone') aria-invalid="true" @enderror>
                        </div>
                        <p id="profile-phone-help" class="mt-1.5 text-[13px] text-villa-muted">{{ __('Digunakan admin untuk konfirmasi reservasi melalui WhatsApp.') }}</p>
                        <x-input-error :messages="$errors->get('phone')" />
                    </div>

                    <div class="pt-1">
                        <button type="submit" class="villa-btn-primary w-full sm:w-auto">
                            {{ __('Simpan profil') }}
                        </button>
                    </div>
                </form>
            </div>
        </section>

        <section aria-labelledby="profile-password-heading" class="overflow-hidden rounded-2xl border border-villa-line bg-villa-card">
            <div class="border-b border-villa-line px-6 py-5">
                <h2 id="profile-password-heading" class="text-lg font-semibold tracking-tight text-villa-ink">
                    {{ __('Ubah kata sandi') }}
                </h2>
                <p class="mt-0.5 text-sm text-villa-muted">
                    {{ __('Gunakan kata sandi minimal 8 karakter agar akun tetap aman.') }}
                </p>
            </div>

            <div class="p-6">
                @if (session('password_status'))
                    <p role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                        {{ session('password_status') }}
                    </p>
                @endif

                <form method="POST" action="{{ route('profile.password') }}" class="flex flex-col gap-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="current-password" class="block text-sm font-medium text-villa-ink">{{ __('Kata sandi saat ini') }}</label>
                        <input id="current-password" name="current_password" type="password" required autocomplete="current-password"
                            class="{{ $inputClass }}" @error('current_password') aria-invalid="true" @enderror>
                        <x-input-error :messages="$errors->get('current_password')" />
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="new-password" class="block text-sm font-medium text-villa-ink">{{ __('Kata sandi baru') }}</label>
                            <input id="new-password" name="password" type="password" required autocomplete="new-password"
                                class="{{ $inputClass }}" @error('password') aria-invalid="true" @enderror>
                            <x-input-error :messages="$errors->get('password')" />
                        </div>

                        <div>
                            <label for="new-password-confirmation" class="block text-sm font-medium text-villa-ink">{{ __('Konfirmasi kata sandi baru') }}</label>
                            <input id="new-password-confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                                class="{{ $inputClass }}">
                        </div>
                    </div>

                    <div class="pt-1">
                        <button type="submit" class="villa-btn-primary w-full sm:w-auto">
                            {{ __('Perbarui kata sandi') }}
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </div>
</x-layouts.dashboard>
