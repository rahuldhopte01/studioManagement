@forelse ($notifications as $notification)
    <div class="portal-notification-item {{ $notification['is_unread'] ? 'is-unread' : '' }}">
        <div class="portal-notification-icon {{ $notification['level_class'] }}">
            <i class="ti ti-{{ $notification['icon'] }}"></i>
        </div>
        <div class="portal-notification-body">
            <div class="portal-notification-row">
                <div class="portal-notification-title">{{ $notification['title'] }}</div>
                <div class="portal-notification-time">{{ $notification['created_human'] }}</div>
            </div>
            <div class="portal-notification-message">{{ $notification['message'] }}</div>
            <div class="portal-notification-actions">
                @if (!empty($notification['action_url']))
                    <a href="{{ $notification['action_url'] }}"
                        class="portal-notification-action js-notification-action"
                        data-id="{{ $notification['id'] }}">
                        {{ __('Open') }}
                    </a>
                @endif
                @if ($notification['is_unread'])
                    <button type="button"
                        class="portal-notification-read js-notification-read"
                        data-id="{{ $notification['id'] }}">
                        {{ __('Mark read') }}
                    </button>
                @endif
            </div>
        </div>
    </div>
@empty
    <div class="portal-notification-empty">
        <i class="ti ti-bell-off"></i>
        <span>{{ __('No notifications yet.') }}</span>
    </div>
@endforelse
