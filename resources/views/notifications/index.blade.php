<x-layouts.dashboard title="Notifikasi">
    <div class="flex flex-col gap-6">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-villa-ink sm:text-[1.75rem]">{{ __('Notifikasi') }}</h1>
                <p class="mt-2 text-sm text-villa-muted">{{ $unreadCount }} {{ __('notifikasi belum dibaca.') }}</p>
            </div>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.readAll') }}">
                    @csrf
                    <button type="submit" class="villa-btn-secondary">{{ __('Tandai semua dibaca') }}</button>
                </form>
            @endif
        </header>

        @if (session('success'))
            <p role="status" class="rounded-lg border border-villa-line bg-villa-card p-4 text-sm text-villa-ink">{{ __(session('success')) }}</p>
        @endif

        <section aria-label="Daftar notifikasi" class="overflow-hidden rounded-2xl border border-villa-line bg-villa-card">
            <nav aria-label="Filter notifikasi" class="flex gap-2 border-b border-villa-line p-4 sm:px-6">
                @foreach (['all' => 'Semua', 'unread' => 'Belum dibaca'] as $value => $label)
                    <a href="{{ route('notifications.index', ['status' => $value]) }}"
                        @if ($filter === $value) aria-current="page" @endif
                        class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium {{ $filter === $value ? 'bg-villa-tint text-villa-accent' : 'text-villa-muted hover:bg-villa-tint' }}">{{ __($label) }}</a>
                @endforeach
            </nav>

            <ul class="divide-y divide-villa-line">
                @forelse ($notifications as $notification)
                    <li class="flex gap-3 px-4 py-5 sm:gap-4 sm:px-6">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-lg {{ $notification->read_at ? 'bg-villa-tint text-villa-muted' : 'bg-villa-tint text-villa-accent' }}">
                            <x-icon name="bell" class="size-5" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="font-semibold text-villa-ink">{{ __($notification->data['title'] ?? 'Notifikasi') }}</h2>
                                @unless ($notification->read_at)
                                    <span class="rounded-md bg-villa-tint px-2 py-1 text-xs font-semibold text-villa-accent">{{ __('Belum dibaca') }}</span>
                                @endunless
                            </div>
                            @if (isset($notification->data['reservation_id']))
                                <p class="mt-1 text-sm font-medium text-villa-muted">{{ __('Reservasi') }} #{{ $notification->data['reservation_id'] }}</p>
                            @endif
                            @php
                                [$message, $deadline] = array_pad(explode(' Batas pembayaran ', $notification->data['message'] ?? '', 2), 2, null);
                            @endphp
                            <p class="mt-1 break-words text-sm leading-relaxed text-villa-muted">{{ __($message) }}@if ($deadline !== null){{ __(' Batas pembayaran ').$deadline }}@endif</p>
                            <time datetime="{{ $notification->created_at->toIso8601String() }}" class="mt-2 block text-xs text-villa-muted">{{ $notification->created_at->copy()->timezone(config('app.villa_timezone'))->format('d/m/Y H:i') }} WITA</time>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <form method="POST" action="{{ route('notifications.open', $notification->id) }}">
                                    @csrf
                                    <button type="submit" class="villa-btn-secondary">
                                        @if (($notification->data['category'] ?? null) === 'review')
                                            {{ auth()->user()->isUser() ? ($notification->type === 'review.invited' ? __('Beri ulasan') : __('Lihat reservasi')) : 'Lihat ulasan dan masukan' }}
                                        @else
                                            {{ auth()->user()->isOwner() ? (($notification->data['category'] ?? null) === 'payment' ? 'Lihat pembayaran' : 'Lihat jadwal') : __('Lihat reservasi') }}
                                        @endif
                                    </button>
                                </form>
                                @unless ($notification->read_at)
                                    <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                        @csrf
                                        <button type="submit" class="villa-btn-secondary">{{ __('Tandai dibaca') }}</button>
                                    </form>
                                @endunless
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="px-6 py-10 text-center text-sm text-villa-muted">{{ $filter === 'unread' ? __('Tidak ada notifikasi belum dibaca.') : __('Belum ada notifikasi.') }}</li>
                @endforelse
            </ul>
            @if ($notifications->hasPages())
                <div class="border-t border-villa-line p-4 sm:px-6">{{ $notifications->links() }}</div>
            @endif
        </section>
    </div>
</x-layouts.dashboard>
