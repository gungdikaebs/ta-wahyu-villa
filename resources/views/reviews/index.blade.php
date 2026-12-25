<x-layouts.dashboard title="Ulasan dan masukan">
    <div class="flex max-w-5xl flex-col gap-6">
        <header>
            <h1 class="text-2xl font-bold tracking-tight text-villa-ink">Ulasan dan masukan</h1>
            <p class="mt-2 text-sm text-villa-muted">Nilai dan komentar publik memerlukan persetujuan admin. Masukan pribadi hanya dapat dibaca oleh tamu penulis, admin, dan pemilik.</p>
        </header>
        @if (session('status'))
            <p role="status" class="rounded-xl bg-emerald-50 p-4 text-emerald-800">{{ session('status') }}</p>
        @endif
        <nav aria-label="Filter ulasan" class="flex flex-wrap gap-2">
            @foreach (['' => 'Semua', 'pending' => 'Menunggu moderasi', 'approved' => 'Diterbitkan', 'rejected' => 'Perlu revisi', 'private' => 'Hanya pribadi'] as $value => $label)
                <a href="{{ url()->current() }}{{ $value ? '?status='.$value : '' }}"
                    @if (!request('reservation') && request('status', '') === $value) aria-current="page" @endif
                    class="inline-flex min-h-11 items-center rounded-lg border border-villa-line px-3 text-sm font-medium hover:bg-villa-tint aria-[current]:bg-villa-accent aria-[current]:text-white">{{ $label }}</a>
            @endforeach
        </nav>
        @forelse ($reviews as $review)
            <article class="min-w-0 rounded-2xl border border-villa-line bg-villa-card p-5 wrap-anywhere sm:p-6">
                <header class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold">Reservasi #{{ $review->reservation_id }} · {{ $review->reservation->guest_name }}</h2>
                        <p class="mt-1 text-sm text-villa-muted">{{ $review->reservation->units->pluck('name')->join(', ') }} · {{ $review->reservation->check_in->format('d/m/Y') }} – {{ $review->reservation->check_out->format('d/m/Y') }}</p>
                    </div>
                    <span class="rounded-lg bg-villa-tint px-3 py-1 text-sm font-semibold text-villa-accent">{{ $review->label() }}</span>
                </header>
                @if ($review->rating)
                    <h3 class="mt-5 font-semibold">Ulasan publik · {{ $review->rating }}/5 ★</h3>
                    <p class="mt-2 whitespace-pre-line">{{ $review->comment }}</p>
                @endif
                @if ($review->reason !== null)
                    <p class="mt-3 text-sm text-villa-muted">Alasan revisi · {{ $review->reason }}</p>
                @endif
                @if ($review->private_feedback !== null)
                    <div class="mt-5 rounded-xl bg-villa-tint p-4">
                        <h3 class="font-semibold text-villa-accent">Masukan pribadi</h3>
                        <p class="mt-2 whitespace-pre-line">{{ $review->private_feedback }}</p>
                    </div>
                @endif
                @if (auth()->user()->isAdmin() && $review->status === 'pending')
                    <form method="POST" action="{{ route('admin.reviews.moderate', $review) }}" class="mt-5 border-t border-villa-line pt-4">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="revision" value="{{ $review->revision }}">
                        <input type="hidden" name="review_id" value="{{ $review->id }}">
                        <label class="block text-sm font-semibold">Alasan jika ditolak (wajib saat menolak)
                            <textarea maxlength="500" rows="2" name="reason" class="mt-2 w-full rounded-lg border border-villa-line bg-villa-card p-3 font-normal" placeholder="Misalnya, hapus nomor telepon dari komentar.">{{ old('review_id') == $review->id && is_string(old('reason')) ? old('reason') : '' }}</textarea>
                        </label>
                        @if (old('review_id') == $review->id)
                            <x-input-error :messages="$errors->all()" />
                        @endif
                        <div class="mt-4 flex flex-wrap gap-3">
                            <button class="villa-btn-primary" name="decision" value="approved">Terbitkan ulasan</button>
                            <button class="villa-btn-secondary" name="decision" value="rejected">Tolak dan minta revisi</button>
                        </div>
                    </form>
                @endif
            </article>
        @empty
            <p class="rounded-xl border border-villa-line p-6 text-villa-muted">Belum ada kiriman untuk pilihan ini.</p>
        @endforelse
        {{ $reviews->links() }}
    </div>
</x-layouts.dashboard>
