@props(['status' => null])

@if ($status === null)
    <span class="inline-flex items-center rounded-md bg-stone-100 px-2.5 py-1 text-xs font-medium text-stone-700">{{ __('Belum ada tagihan') }}</span>
@else
    <span @class([
        'inline-flex items-center rounded-md px-2.5 py-1 text-xs font-semibold',
        'bg-emerald-100 text-emerald-900' => in_array($status->value, ['paid', 'refunded'], true),
        'bg-amber-100 text-amber-900' => in_array($status->value, ['unpaid', 'pending', 'refund_pending', 'review'], true),
        'bg-red-100 text-red-900' => in_array($status->value, ['failed', 'expired'], true),
        'bg-stone-100 text-stone-700' => $status->value === 'cancelled',
    ])>
        {{ __($status->label()) }}
    </span>
@endif
