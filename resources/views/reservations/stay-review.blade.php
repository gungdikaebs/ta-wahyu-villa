<section id="ulasan" class="max-w-3xl overflow-hidden rounded-2xl border border-villa-line bg-villa-card">
    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-villa-line px-5 py-4 sm:px-6">
        <h2 class="text-lg font-semibold tracking-tight text-villa-ink">{{ __('Ulasan dan masukan') }}</h2>
        @if ($review?->rating)
            <span class="rounded-md bg-villa-tint px-2.5 py-1 text-[13px] font-medium text-villa-accent">{{ __($review->label()) }}</span>
        @endif
    </header>

    <div class="flex flex-col gap-6 p-5 sm:p-6">
        @if ($review?->rating)
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h3 class="text-[13px] font-medium text-villa-muted">{{ __('Ulasan publik') }}</h3>
                    <x-rating-stars :rating="$review->rating" />
                    <span class="text-[13px] font-semibold tabular-nums text-villa-ink">{{ $review->rating }}/5</span>
                </div>
                <p class="mt-2.5 whitespace-pre-line wrap-anywhere text-base leading-relaxed text-villa-ink">{{ $review->comment }}</p>
            </div>
        @endif

        @if ($review?->private_feedback !== null)
            <div class="border-l-2 border-villa-accent/60 pl-4">
                <h3 class="text-[13px] font-medium text-villa-accent">{{ __('Masukan pribadi diterima') }}</h3>
                <p class="mt-1.5 whitespace-pre-line wrap-anywhere text-base leading-relaxed text-villa-ink/90">{{ $review->private_feedback }}</p>
            </div>
        @endif

        @if ($canFeedback && $review?->isUnpublishedLegacy())
            <form class="flex flex-col items-start gap-4 border-t border-villa-line pt-5" method="POST" action="{{ route('reservations.reviews.store', $reservation) }}">
                @csrf
                <p class="max-w-[58ch] text-sm leading-relaxed text-villa-muted">
                    {{ __('Ulasan langsung terbit dengan nama depan, inisial, bulan menginap, nilai, dan komentar Anda. Hindari mencantumkan data pribadi.') }}
                </p>
                <button type="submit" name="publish_existing" value="1" class="villa-btn-primary">
                    {{ __('Terbitkan ulasan saya') }}
                </button>
            </form>
        @elseif ($canFeedback && ! $review?->rating)
            <form class="flex flex-col gap-5 {{ $review?->private_feedback !== null ? 'border-t border-villa-line pt-6' : '' }}" action="{{ route('reservations.reviews.store', $reservation) }}" method="POST">
                @csrf
                <div>
                    <h3 class="text-base font-semibold text-villa-ink">{{ __('Ulasan publik') }}</h3>
                    <p class="mt-1 max-w-[60ch] text-sm leading-relaxed text-villa-muted">
                        {{ __('Ulasan langsung terbit dengan nama depan, inisial, bulan menginap, nilai, dan komentar Anda. Hindari mencantumkan data pribadi.') }}
                    </p>
                </div>

                <fieldset class="min-w-0">
                    <legend class="mb-2.5 block text-sm font-medium text-villa-ink">{{ __('Nilai pengalaman menginap') }}</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach (range(1, 5) as $score)
                            <label class="group relative flex min-h-11 min-w-12 cursor-pointer items-center justify-center gap-1 rounded-lg border border-villa-line bg-white px-3 text-sm font-semibold tabular-nums text-villa-ink transition-colors hover:border-villa-accent/60 has-checked:border-villa-accent has-checked:bg-villa-accent has-checked:text-white has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-villa-accent">
                                <input type="radio" name="rating" value="{{ $score }}" required class="sr-only" @checked(old('rating', $review?->rating) == $score)>
                                <span aria-hidden="true">★</span>
                                <span>{{ $score }}</span>
                                <span class="sr-only">{{ $score }}/5</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div>
                    <label for="review-comment" class="mb-2 block text-sm font-medium text-villa-ink">{{ __('Komentar publik') }}</label>
                    <textarea id="review-comment" required name="comment" rows="4" maxlength="1500"
                        class="block w-full rounded-lg border border-villa-line bg-white p-3.5 text-base leading-relaxed text-villa-ink transition-colors hover:border-villa-accent/55 focus:border-villa-accent">{{ is_string(old('comment')) ? old('comment') : $review?->comment }}</textarea>
                </div>

                <div>
                    <button class="villa-btn-primary" type="submit">{{ __('Terbitkan ulasan') }}</button>
                </div>
            </form>
        @endif

        @if ($canFeedback && $review?->private_feedback === null)
            <form class="flex flex-col gap-4 border-t border-villa-line pt-6" action="{{ route('reservations.reviews.store', $reservation) }}" method="POST">
                @csrf
                <div>
                    <label for="private_feedback" class="text-base font-semibold text-villa-ink">{{ __('Masukan pribadi') }}</label>
                    <p id="privacy-note" class="mt-1 max-w-[60ch] text-sm leading-relaxed text-villa-muted">
                        {{ __('Hanya Anda, admin, dan pemilik villa yang dapat membaca bagian ini.') }}
                    </p>
                    <p id="feedback-limit" class="mt-0.5 text-[13px] text-villa-muted">
                        {{ __('Anda dapat mengirim masukan pribadi satu kali per reservasi. Ulasan publik dikirim terpisah.') }}
                    </p>
                </div>
                <textarea required id="private_feedback" name="private_feedback" aria-describedby="privacy-note feedback-limit" rows="4" maxlength="3000"
                    class="block w-full rounded-lg border border-villa-line bg-white p-3.5 text-base leading-relaxed text-villa-ink transition-colors hover:border-villa-accent/55 focus:border-villa-accent">{{ is_string(old('private_feedback')) ? old('private_feedback') : '' }}</textarea>
                <div>
                    <button class="villa-btn-secondary" type="submit">{{ __('Kirim masukan pribadi') }}</button>
                </div>
            </form>
        @endif
    </div>
</section>
