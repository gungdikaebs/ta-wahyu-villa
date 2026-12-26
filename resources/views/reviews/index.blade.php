<x-layouts.dashboard title="Ulasan dan masukan">
    <div class="flex max-w-5xl flex-col gap-8">
        <header>
            <p class="text-[13px] font-medium text-villa-muted">Pemantauan tamu</p>
            <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-villa-ink sm:text-[1.75rem]">Ulasan dan masukan</h1>
            <p class="mt-2 max-w-[62ch] text-base leading-relaxed text-villa-muted">
                Ulasan publik langsung terbit saat tamu mengirimnya. Masukan pribadi hanya dapat dibaca oleh penulis, admin, dan pemilik villa.
            </p>
        </header>

        @if (session('status'))
            <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-3.5 text-sm font-medium text-emerald-800">
                {{ session('status') }}
            </p>
        @endif

        <nav aria-label="Filter ulasan" class="flex flex-wrap gap-1 border-b border-villa-line">
            @foreach (['' => 'Semua', 'published' => 'Diterbitkan', 'private' => 'Hanya pribadi'] as $value => $label)
                <a href="{{ url()->current() }}{{ $value ? '?status='.$value : '' }}"
                    @if (!request('reservation') && request('status', '') === $value) aria-current="page" @endif
                    class="-mb-px inline-flex min-h-11 items-center border-b-2 border-transparent px-4 text-sm font-medium text-villa-muted transition-colors hover:text-villa-ink aria-[current]:border-villa-accent aria-[current]:font-semibold aria-[current]:text-villa-accent">
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        <div class="flex flex-col gap-5">
            @forelse ($reviews as $review)
                <article class="min-w-0 overflow-hidden rounded-2xl border border-villa-line bg-villa-card wrap-anywhere">
                    <header class="flex flex-wrap items-start justify-between gap-3 border-b border-villa-line px-6 py-4">
                        <div class="min-w-0">
                            <h2 class="text-base font-semibold tracking-tight text-villa-ink">
                                {{ $review->reservation->guest_name }}
                                <span class="font-normal text-villa-muted">· Reservasi #{{ $review->reservation_id }}</span>
                            </h2>
                            <p class="mt-1 text-[13px] tabular-nums text-villa-muted">
                                {{ $review->reservation->units->pluck('name')->join(', ') }}
                                ·
                                <time datetime="{{ $review->reservation->check_in->toDateString() }}">{{ $review->reservation->check_in->locale('id')->translatedFormat('d F Y') }}</time>
                                –
                                <time datetime="{{ $review->reservation->check_out->toDateString() }}">{{ $review->reservation->check_out->locale('id')->translatedFormat('d F Y') }}</time>
                            </p>
                        </div>
                        <span class="shrink-0 rounded-md bg-villa-tint px-2.5 py-1 text-[13px] font-medium text-villa-accent">
                            {{ $review->label() }}
                        </span>
                    </header>

                    <div class="flex flex-col gap-5 px-6 py-5">
                        @if ($review->rating)
                            <div>
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <h3 class="text-[13px] font-medium text-villa-muted">Ulasan publik</h3>
                                    <x-rating-stars :rating="$review->rating" />
                                    <span class="text-[13px] font-semibold tabular-nums text-villa-ink">{{ $review->rating }}/5</span>
                                </div>
                                <p class="mt-2.5 max-w-[65ch] whitespace-pre-line text-base leading-relaxed text-villa-ink">{{ $review->comment }}</p>
                            </div>
                        @endif

                        @if ($review->private_feedback !== null)
                            <div class="border-l-2 border-villa-accent/60 pl-4">
                                <h3 class="text-[13px] font-medium text-villa-accent">Masukan pribadi</h3>
                                <p class="mt-1.5 max-w-[65ch] whitespace-pre-line text-base leading-relaxed text-villa-ink/90">{{ $review->private_feedback }}</p>
                            </div>
                        @endif
                    </div>
                </article>
            @empty
                <p class="rounded-2xl border border-villa-line bg-villa-card px-6 py-10 text-base text-villa-muted">
                    Belum ada kiriman untuk pilihan ini.
                </p>
            @endforelse
        </div>

        @if ($reviews->hasPages())
            <div class="pt-2">
                {{ $reviews->links() }}
            </div>
        @endif
    </div>
</x-layouts.dashboard>
