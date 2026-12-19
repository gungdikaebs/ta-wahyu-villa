<x-layouts.dashboard title="Detail Pelanggan">
    <div class="flex flex-col gap-6">
        <header>
            <a href="{{ $listUrl }}" class="villa-link min-h-11 text-sm font-semibold text-villa-accent">
                <span aria-hidden="true">←</span> Kembali ke daftar pelanggan
            </a>
            <h1 class="mt-2 text-2xl font-bold wrap-anywhere tracking-tight text-villa-ink sm:text-[1.75rem]">
                {{ $customer->name }}
            </h1>
        </header>

        <section aria-labelledby="customer-account-heading" class="max-w-3xl rounded-2xl border border-villa-line bg-villa-card">
            <h2 id="customer-account-heading" class="border-b border-villa-line px-4 py-4 text-lg font-semibold text-villa-ink sm:px-6">
                Informasi akun
            </h2>
            <dl class="grid gap-x-8 gap-y-5 px-4 py-5 sm:grid-cols-2 sm:px-6">
                <div>
                    <dt class="text-sm font-medium text-villa-muted">Email</dt>
                    <dd class="mt-1 wrap-anywhere text-villa-ink">{{ $customer->email }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-villa-muted">Tanggal daftar</dt>
                    <dd class="mt-1 text-villa-ink">
                        @if ($customer->created_at !== null)
                            <time datetime="{{ $customer->created_at->toIso8601String() }}">
                                {{ $customer->created_at->copy()->timezone(config('app.villa_timezone'))->locale('id')->translatedFormat('d F Y') }}
                            </time>
                        @else
                            Belum tercatat
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-villa-muted">ID pelanggan</dt>
                    <dd class="mt-1 tabular-nums text-villa-ink">{{ $customer->id }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-villa-muted">Jenis akun</dt>
                    <dd class="mt-1 text-villa-ink">Pelanggan</dd>
                </div>
            </dl>
        </section>
    </div>
</x-layouts.dashboard>
