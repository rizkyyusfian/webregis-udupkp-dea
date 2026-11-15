@props(['notifications', 'unreadCount'])
<div class="dropdown participant-notifications">
    <button class="btn notification-toggle" id="notification-toggle" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-controls="notification-panel" aria-label="Notifikasi, {{ $unreadCount ? $unreadCount.' belum dibaca' : 'tidak ada yang belum dibaca' }}">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>
        @if($unreadCount)<span class="notification-badge" aria-hidden="true">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>@endif
    </button>
    <section class="dropdown-menu dropdown-menu-end notification-panel" id="notification-panel" aria-labelledby="notification-title" tabindex="0">
        <div class="notification-heading">
            <h2 class="h6 mb-1" id="notification-title">Notifikasi</h2>
            <p class="text-secondary mb-0">{{ $unreadCount ? $unreadCount.' belum dibaca' : 'Semua notifikasi sudah dibaca' }}</p>
        </div>
        @forelse($notifications as $notification)
            <article @class(['notification-item', 'notification-item--unread' => !$notification->dibaca_pada])>
                <h3 class="h6 mb-2">{{ $notification->judul }}</h3>
                <p class="text-secondary mb-2">{{ $notification->pesan }}</p>
                <time class="text-secondary" datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->timezone(config('app.timezone'))->format('d-m-Y H:i') }}</time>
                @if(!$notification->dibaca_pada)
                    <form method="post" action="{{ route('participant.notifications.read', $notification) }}" class="mt-3">
                        @csrf @method('PATCH')
                        <button class="btn btn-sm btn-outline-primary" type="submit">Tandai dibaca<span class="visually-hidden">: {{ $notification->judul }}</span></button>
                    </form>
                @endif
            </article>
        @empty
            <p class="text-secondary p-3 mb-0">Belum ada notifikasi. Informasi pengajuan Anda akan muncul di sini.</p>
        @endforelse
    </section>
</div>
