@props(['status'])

<span @class([
    'inline-flex items-center rounded-md px-2.5 py-1 text-xs font-semibold',
    'bg-amber-100 text-amber-900' => $status === \App\Enums\ReservationStatus::Pending,
    'bg-emerald-100 text-emerald-900' => $status === \App\Enums\ReservationStatus::Confirmed,
    'bg-red-100 text-red-900' => $status === \App\Enums\ReservationStatus::Rejected,
    'bg-stone-100 text-stone-700' => $status === \App\Enums\ReservationStatus::Cancelled,
])>
    {{ __($status->label()) }}
</span>
