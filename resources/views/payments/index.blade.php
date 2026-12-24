<x-layouts.dashboard :title="$isAdmin ? 'Kelola Pembayaran' : 'Pemantauan Pembayaran'">
    <div class="flex flex-col gap-6">
        <header>
            <h1 class="text-2xl font-bold tracking-tight text-villa-ink sm:text-[1.75rem]">{{ $isAdmin ? 'Kelola Pembayaran' : 'Pemantauan Pembayaran' }}</h1>
            <p class="mt-1.5 text-sm text-villa-muted">{{ __('Pantau transaksi pembayaran online dan pengembalian dana reservasi melalui Midtrans Sandbox.') }}</p>
        </header>

        @if (session('status'))
            <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ __(session('status')) }}</p>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ __($error) }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section aria-label="Ringkasan pembayaran" class="grid gap-3 sm:grid-cols-3">
            @foreach ([
                ['Pembayaran lunas', 'paid', 'text-emerald-800'],
                ['Menunggu refund', 'refund_pending', 'text-amber-800'],
                ['Dana dikembalikan', 'refunded', 'text-villa-ink']
            ] as [$label, $key, $color])
                <div class="rounded-2xl border border-villa-line bg-villa-card p-5">
                    <p class="text-sm font-medium text-villa-muted">{{ __($label) }}</p>
                    <p class="mt-2 text-xl font-bold tabular-nums tracking-tight sm:text-2xl {{ $color }}">Rp {{ number_format($summary[$key], 0, ',', '.') }}</p>
                </div>
            @endforeach
        </section>

        <section aria-label="Daftar pembayaran" class="overflow-hidden rounded-2xl border border-villa-line bg-villa-card">
            <div class="flex flex-wrap items-end justify-between gap-4 border-b border-villa-line p-4 sm:p-6">
                <div>
                    <h2 class="text-lg font-semibold text-villa-ink">{{ __('Riwayat transaksi') }}</h2>
                    <p class="mt-1 text-sm text-villa-muted">{{ $payments->total() }} transaksi</p>
                </div>

                <form method="GET" action="{{ route($isAdmin ? 'admin.payments.index' : 'owner.payments.index') }}" class="flex flex-wrap items-end gap-2">
                    <div>
                        <label for="payment-status" class="mb-1.5 block text-sm font-semibold text-villa-ink">{{ __('Status pembayaran') }}</label>
                        <select id="payment-status" name="status" class="min-h-11 w-full rounded-lg border border-villa-line bg-villa-card px-3 text-sm text-villa-ink">
                            <option value="">{{ __('Semua status') }}</option>
                            @foreach (\App\Enums\PaymentStatus::cases() as $paymentStatus)
                                <option value="{{ $paymentStatus->value }}" @selected(($status ?? '') === $paymentStatus->value)>{{ $paymentStatus->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="villa-btn-secondary"><x-icon name="search" class="size-4" /> {{ __('Filter') }}</button>
                </form>
            </div>

            <div class="divide-y divide-villa-line">
                @forelse ($payments as $payment)
                    <article class="grid gap-3 px-4 py-4 sm:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)_auto] sm:items-center sm:px-6">
                        <div class="min-w-0">
                            <p class="font-semibold text-villa-ink">{{ __('Reservasi') }} #{{ $payment->reservation->id }}</p>
                            @if ($isAdmin)
                                <p class="mt-1 text-sm wrap-anywhere text-villa-muted">{{ $payment->order_id }}</p>
                            @endif
                            <p class="mt-1 text-sm tabular-nums text-villa-muted">{{ $payment->reservation->check_in->format('d/m/Y') }} – {{ $payment->reservation->check_out->format('d/m/Y') }}</p>
                        </div>
                        <div class="min-w-0">
                            <p class="font-semibold tabular-nums text-villa-ink">Rp {{ number_format($payment->amount, 0, ',', '.') }}</p>
                            <div class="mt-1.5 flex flex-wrap gap-1.5">
                                <x-payment-status :status="$payment->status" />
                                @if ($payment->payment_type)
                                    <span class="inline-flex items-center rounded-md bg-villa-tint px-2.5 py-1 text-xs font-medium text-villa-muted">{{ strtoupper(str_replace('_', ' ', $payment->payment_type)) }}</span>
                                @endif
                            </div>
                        </div>
                        @if ($isAdmin)
                            <a href="{{ route('admin.reservations.show', $payment->reservation) }}" class="villa-btn-secondary justify-self-start sm:justify-self-end" aria-label="Detail pembayaran reservasi {{ $payment->reservation->id }}">{{ __('Detail') }} <x-icon name="arrow-right" class="size-4" /></a>
                        @else
                            <p class="text-sm text-villa-muted sm:text-right">{{ $payment->created_at->setTimezone(config('app.villa_timezone'))->format('d/m/Y') }}</p>
                        @endif
                    </article>
                @empty
                    <p class="px-4 py-8 text-sm text-villa-muted sm:px-6">{{ __('Belum ada transaksi yang sesuai.') }}</p>
                @endforelse
            </div>

            @if ($payments->hasPages())
                <nav aria-label="Halaman daftar pembayaran" class="flex flex-wrap items-center justify-between gap-3 border-t border-villa-line px-4 py-4 text-sm text-villa-muted sm:px-6">
                    @if ($payments->isNotEmpty())
                        <p>Menampilkan {{ $payments->firstItem() }}–{{ $payments->lastItem() }} dari {{ $payments->total() }} transaksi</p>
                    @endif
                    <div class="flex flex-wrap gap-2">
                        @if ($payments->currentPage() > $payments->lastPage())
                            <a href="{{ $payments->url(1) }}" class="villa-btn-secondary">{{ __('Halaman pertama') }}</a>
                        @elseif ($payments->previousPageUrl())
                            <a href="{{ $payments->previousPageUrl() }}" rel="prev" class="villa-btn-secondary">{{ __('Sebelumnya') }}</a>
                        @endif
                        @if ($payments->nextPageUrl())
                            <a href="{{ $payments->nextPageUrl() }}" rel="next" class="villa-btn-secondary">{{ __('Berikutnya') }}</a>
                        @endif
                    </div>
                </nav>
            @endif
        </section>
    </div>
</x-layouts.dashboard>
