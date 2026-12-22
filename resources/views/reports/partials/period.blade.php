<form method="GET" action="{{ route($reportRoute) }}" class="rounded-2xl border border-villa-line bg-villa-card p-4 sm:p-6">
    <h2 class="text-lg font-semibold text-villa-ink">Periode laporan</h2>
    <p class="mt-1 text-sm text-villa-muted">Tanggal awal dan akhir termasuk dalam periode (WITA).</p>
    @if ($errors->any())
        <div role="alert" class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-800">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end">
        @foreach (['start_date' => 'Tanggal awal', 'end_date' => 'Tanggal akhir'] as $field => $label)
            @php($previous = old($field))
            <div class="min-w-0">
                <label for="{{ $field }}" class="mb-1.5 block text-sm font-semibold text-villa-ink">{{ $label }}</label>
                <input id="{{ $field }}" name="{{ $field }}" type="date" value="{{ is_string($previous) ? $previous : $period[$field] }}" required @error($field) aria-invalid="true" @enderror
                    class="min-h-11 w-full rounded-lg border border-villa-line bg-villa-card px-3 text-villa-ink">
            </div>
        @endforeach
        <button type="submit" class="villa-btn-primary">Tampilkan laporan</button>
        <a href="{{ route($reportRoute) }}" class="villa-btn-secondary">Reset periode</a>
    </div>
</form>
