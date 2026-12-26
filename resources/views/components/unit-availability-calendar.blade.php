@props(['unit', 'days', 'monthLabel', 'compact' => false, 'heading' => null])

@php
    $today = today(config('app.villa_timezone'))->toDateString();
    $statuses = [
        'available' => ['Tersedia', 'text-villa-ink hover:bg-villa-tint/70'],
        'pending_payment' => ['Menunggu pembayaran (terkunci)', 'bg-amber-100/90 text-amber-950'],
        'maintenance' => ['Perbaikan', 'bg-violet-100 text-violet-950'],
        'occupied' => ['Terisi', 'bg-red-100/80 text-red-900'],
        'past' => ['Lewat', 'text-villa-muted/45'],
    ];
    $weekdays = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
    $availableCount = collect($days)->where('status', 'available')->count();
@endphp

<div @class([
    'min-w-0',
    'rounded-2xl border border-villa-line bg-villa-card p-5 sm:p-6' => ! $compact,
])>
    @if ($compact)
        <div class="mb-4 flex items-baseline justify-between gap-3 text-[13px]">
            <span class="text-villa-muted">{{ __('Ringkasan bulan ini') }}</span>
            <span class="font-semibold tabular-nums text-villa-ink">
                {{ $availableCount > 0 ? $availableCount.__(' malam tersedia') : __('Penuh bulan ini') }}
            </span>
        </div>
    @else
        <div class="mb-5 flex flex-wrap items-baseline justify-between gap-3 border-b border-villa-line pb-4">
            <h3 class="text-lg font-semibold tracking-tight text-villa-ink">{{ $heading ?? $unit->name }}</h3>
            <span class="text-[13px] font-medium tabular-nums text-villa-muted">
                {{ $availableCount > 0 ? $availableCount.__(' malam tersedia') : __('Penuh bulan ini') }}
            </span>
        </div>
    @endif

    <table class="w-full table-fixed border-separate border-spacing-1 text-center">
        <caption class="sr-only">
            {{ $unit->name }} {{ $monthLabel }}
        </caption>
        <thead>
            <tr>
                @foreach ($weekdays as $dayName)
                    <th scope="col" class="pb-2 text-[13px] font-medium text-villa-muted">
                        <span aria-hidden="true">{{ mb_substr(__($dayName), 0, 3) }}</span>
                        <span class="sr-only">{{ __($dayName) }}</span>
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach (array_chunk($days, 7) as $week)
                <tr>
                    @foreach ($week as $day)
                        @if ($day === null)
                            <td class="p-0"></td>
                        @else
                            @php
                                [$label, $cellColors] = $statuses[$day['status']];
                                $isToday = $day['date'] === $today;
                            @endphp
                            <td data-date="{{ $day['date'] }}" data-status="{{ $day['status'] }}"
                                title="{{ $day['date'] }} — {{ __($label) }}{{ $isToday ? __(' (Hari ini)') : '' }}"
                                @class([
                                    $cellColors,
                                    'rounded-lg align-middle transition-colors',
                                    'h-10' => $compact,
                                    'h-11 sm:h-12' => ! $compact,
                                    'outline-2 -outline-offset-2 outline-villa-accent' => $isToday,
                                ])>
                                <time datetime="{{ $day['date'] }}" @class([
                                    'block text-sm leading-none tabular-nums',
                                    'font-semibold text-villa-accent' => $isToday,
                                    'font-medium' => ! $isToday && $day['status'] !== 'past',
                                    'font-normal' => $day['status'] === 'past',
                                    'line-through decoration-red-400/80' => $day['status'] === 'occupied',
                                ])>{{ $day['day'] }}</time>
                                <span class="sr-only">{{ __($label) }}{{ $isToday ? __(', hari ini') : '' }}</span>
                            </td>
                        @endif
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
