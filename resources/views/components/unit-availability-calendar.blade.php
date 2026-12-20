@props(['unit', 'days', 'monthLabel', 'compact' => false])

@php
    $statuses = [
        'available' => ['✓', 'Tersedia', 'bg-emerald-50 text-emerald-800'],
        'pending_payment' => ['…', 'Menunggu pembayaran (terkunci)', 'bg-amber-100 text-amber-900'],
        'occupied' => ['×', 'Terisi', 'bg-red-50 text-red-800'],
        'past' => ['–', 'Lewat', 'bg-villa-tint text-villa-muted'],
    ];
    $weekdays = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
@endphp

<div @class(['min-w-0', 'rounded-2xl border border-villa-line bg-villa-card p-2.5 sm:p-4' => ! $compact])>
    <table class="w-full table-fixed border-separate border-spacing-1 text-center text-sm">
        <caption @class(['sr-only' => $compact, 'px-1 pb-2 text-left text-base font-bold' => ! $compact])>
            {{ $unit->name }} <span class="sr-only">{{ $monthLabel }}</span>
        </caption>
        <thead class="text-xs text-villa-muted">
            <tr>
                @foreach ($weekdays as $dayName)
                    <th scope="col" class="pb-2 font-medium">
                        <span aria-hidden="true">{{ substr($dayName, 0, 3) }}</span>
                        <span class="sr-only">{{ $dayName }}</span>
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach (array_chunk($days, 7) as $week)
                <tr>
                    @foreach ($week as $day)
                        @if ($day === null)
                            <td></td>
                        @else
                            @php([$symbol, $label, $colors] = $statuses[$day['status']])
                            <td data-date="{{ $day['date'] }}" data-status="{{ $day['status'] }}"
                                @class([$colors, 'rounded-md', 'h-9' => $compact, 'h-11' => ! $compact])>
                                <time datetime="{{ $day['date'] }}" class="block text-xs font-semibold">{{ $day['day'] }}</time>
                                <span aria-hidden="true" class="block text-xs leading-none font-semibold">{{ $symbol }}</span>
                                <span class="sr-only">{{ $label }}</span>
                            </td>
                        @endif
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
