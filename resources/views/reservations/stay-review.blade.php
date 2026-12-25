<section id="ulasan" class="max-w-3xl rounded-2xl border border-villa-line bg-villa-card p-5 sm:p-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-xl font-bold">{{ __('Ulasan dan masukan') }}</h2>
        @if ($review?->rating)
            <span class="rounded-lg bg-villa-tint px-3 py-1 text-sm font-semibold text-villa-accent">{{ __($review->label()) }}</span>
        @endif
    </div>
    @if ($review?->reason !== null)
        <p class="mt-4 wrap-anywhere rounded-lg bg-amber-50 p-4 text-amber-950">{{ __('Alasan dari admin') }} — {{ $review->reason }}</p>
    @endif
    @if ($review?->private_feedback !== null)
        <h3 class="mt-5 font-semibold">{{ __('Masukan pribadi diterima') }}</h3>
        <p class="mt-1 whitespace-pre-line wrap-anywhere text-villa-muted">{{ $review->private_feedback }}</p>
    @endif
    @if ($review?->rating && (! $canReview || $review->status !== 'rejected'))
        <h3 class="mt-5 font-semibold">{{ __('Ulasan publik') }} · {{ $review->rating }}/5</h3>
        <p class="mt-1 whitespace-pre-line wrap-anywhere">{{ $review->comment }}</p>
    @endif
    @if ($canReview && (! $review?->rating || $review->status === 'rejected'))
        <details class="group mt-4" @if ($errors->hasAny(['rating', 'comment']) || $review?->status === 'rejected') open @endif>
            <summary class="villa-btn-secondary w-fit cursor-pointer">{{ $review?->rating ? __('Perbarui ulasan') : __('Beri ulasan') }}</summary>
            <form class="mt-5 flex flex-col gap-5" action="{{ route('reservations.reviews.store', $reservation) }}" method="POST">
                @csrf
                @if ($review?->status === 'rejected')
                    <input type="hidden" name="revision" value="{{ $review->revision }}">
                @endif
                <fieldset class="min-w-0">
                    <legend class="text-lg font-semibold">{{ __('Ulasan publik') }}</legend>
                    <p class="mt-1 text-sm leading-relaxed text-villa-muted">{{ __('Setelah disetujui admin, nama depan, inisial, bulan menginap, nilai dan komentar tampil di beranda. Hindari data pribadi.') }}</p>
                    <label class="mt-4 block text-sm font-semibold">{{ __('Nilai pengalaman menginap') }}
                        <select required name="rating" class="mt-2 block min-h-11 w-full rounded-lg border border-villa-line bg-villa-card px-3 text-base sm:max-w-xs">
                            <option value="">{{ __('Pilih nilai') }}</option>
                            @foreach (range(5, 1) as $score)
                                <option value="{{ $score }}" @selected(old('rating', $review?->rating) == $score)>{{ str_repeat('★', $score) }} ({{ $score }}/5)</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="mt-4 block text-sm font-semibold">{{ __('Komentar publik') }}
                        <textarea required name="comment" rows="4" maxlength="1500" class="mt-2 block w-full rounded-lg border border-villa-line bg-villa-card p-3 text-base font-normal">{{ is_string(old('comment')) ? old('comment') : $review?->comment }}</textarea>
                    </label>
                </fieldset>
                <button class="villa-btn-primary self-start" type="submit">{{ $review?->rating ? __('Kirim ulang ulasan') : __('Kirim ulasan') }}</button>
            </form>
        </details>
    @endif
    @if ($canFeedback && ! $canReview)
        <p class="mt-4 text-sm text-villa-muted">
            {{ __('Ulasan publik dibuka pada') }}
            <strong>{{ $reservation->check_out->addDay()->locale(app()->getLocale())->translatedFormat('d F Y') }}</strong>
            {{ __('pukul 00.00 WITA.') }}
        </p>
    @endif
    @if ($canFeedback && $review?->private_feedback === null)
        <form class="mt-5 border-t border-villa-line pt-5" action="{{ route('reservations.reviews.store', $reservation) }}" method="POST">
            @csrf
            <label for="private_feedback" class="text-lg font-semibold">{{ __('Masukan pribadi') }}</label>
            <p id="privacy-note" class="mt-1 text-sm leading-relaxed text-villa-muted">{{ __('Hanya Anda, admin, dan pemilik villa yang dapat membaca bagian ini.') }}</p>
            <p id="feedback-limit" class="mt-1 text-sm text-villa-muted">{{ __('Anda dapat mengirim masukan pribadi satu kali per reservasi. Ulasan publik dikirim terpisah.') }}</p>
            <textarea required id="private_feedback" name="private_feedback" aria-describedby="privacy-note feedback-limit" rows="4" maxlength="3000"
                class="mt-3 block w-full rounded-lg border border-villa-line bg-villa-card p-3">{{ is_string(old('private_feedback')) ? old('private_feedback') : '' }}</textarea>
            <button class="villa-btn-primary mt-4" type="submit">{{ __('Kirim masukan pribadi') }}</button>
        </form>
    @endif
</section>
