@extends('layouts.admin')

@section('page-title')
    {{ __('Notifications') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ auth()->user()->isPlatformOwner() ? route('platform.dashboard') : route('admin.dashboard') }}">{{ __('Home') }}</a></li>
    <li class="breadcrumb-item">{{ __('Notifications') }}</li>
@endsection

@section('content')
    <div class="row g-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div>
                        <h5 class="mb-1">{{ __('Notification Center') }}</h5>
                        <p class="text-muted mb-0">{{ __('Track ticket, billing, request, and notice activity relevant to your portal account.') }}</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('notifications.index', ['filter' => 'all']) }}"
                            class="btn btn-sm {{ $filter === 'all' ? 'btn-primary' : 'btn-light' }}">
                            {{ __('All') }}
                        </a>
                        <a href="{{ route('notifications.index', ['filter' => 'unread']) }}"
                            class="btn btn-sm {{ $filter === 'unread' ? 'btn-primary' : 'btn-light' }}">
                            {{ __('Unread') }}
                            @if ($unreadCount > 0)
                                <span class="badge bg-white text-primary ms-1">{{ $unreadCount }}</span>
                            @endif
                        </a>
                        @if ($unreadCount > 0)
                            <button type="button" class="btn btn-sm btn-outline-primary js-notification-mark-all">
                                {{ __('Mark all as read') }}
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-body p-0">
                    @forelse ($notifications as $notification)
                        <div class="portal-notification-page-item {{ $notification['is_unread'] ? 'is-unread' : '' }}">
                            <div class="portal-notification-page-icon {{ $notification['level_class'] }}">
                                <i class="ti ti-{{ $notification['icon'] }}"></i>
                            </div>
                            <div class="portal-notification-page-body">
                                <div class="portal-notification-page-head">
                                    <div>
                                        <h6 class="mb-1">{{ $notification['title'] }}</h6>
                                        <div class="text-muted small">{{ $notification['created_human'] }}</div>
                                    </div>
                                    @if ($notification['is_unread'])
                                        <span class="badge bg-light-primary">{{ __('Unread') }}</span>
                                    @endif
                                </div>
                                <div class="text-muted mb-2">{{ $notification['message'] }}</div>
                                <div class="d-flex flex-wrap gap-2">
                                    @if (!empty($notification['action_url']))
                                        <a href="{{ $notification['action_url'] }}"
                                            class="btn btn-sm btn-primary js-notification-action"
                                            data-id="{{ $notification['id'] }}">
                                            {{ __('Open') }}
                                        </a>
                                    @endif
                                    @if ($notification['is_unread'])
                                        <button type="button"
                                            class="btn btn-sm btn-outline-secondary js-notification-read"
                                            data-id="{{ $notification['id'] }}">
                                            {{ __('Mark as read') }}
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-5">
                            <i class="ti ti-bell-off fs-2 d-block mb-2"></i>
                            {{ __('No notifications found for this filter.') }}
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        @if ($notifications->hasPages())
            <div class="col-12">
                <div class="d-flex justify-content-end">
                    {{ $notifications->links() }}
                </div>
            </div>
        @endif
    </div>
@endsection
