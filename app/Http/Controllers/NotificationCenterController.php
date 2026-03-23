<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Pagination\LengthAwarePaginator;

class NotificationCenterController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('filter', 'all');
        $query = $request->user()->notifications();

        if ($filter === 'unread') {
            $query->whereNull('read_at');
        }

        /** @var LengthAwarePaginator $notifications */
        $notifications = $query
            ->orderByRaw('CASE WHEN read_at IS NULL THEN 0 ELSE 1 END')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $notifications->setCollection(
            $notifications->getCollection()->map(fn (DatabaseNotification $notification) => $this->mapNotification($notification))
        );

        return view('admin.notifications.index', [
            'notifications' => $notifications,
            'filter' => $filter,
            'unreadCount' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function count(Request $request): JsonResponse
    {
        return response()->json([
            'count' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function dropdown(Request $request): JsonResponse
    {
        $notifications = $request->user()->notifications()
            ->latest()
            ->take(12)
            ->get()
            ->sortBy([
                ['read_at', 'asc'],
                ['created_at', 'desc'],
            ])
            ->values()
            ->map(fn (DatabaseNotification $notification) => $this->mapNotification($notification));

        return response()->json([
            'count' => $request->user()->unreadNotifications()->count(),
            'html' => view('admin.notifications._dropdown_items', [
                'notifications' => $notifications,
            ])->render(),
        ]);
    }

    public function markRead(Request $request, DatabaseNotification $notification): JsonResponse
    {
        abort_unless($notification->notifiable_id === $request->user()->id, 403, 'Permission Denied.');

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        return response()->json([
            'status' => 'success',
            'count' => $request->user()->fresh()->unreadNotifications()->count(),
        ]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json([
            'status' => 'success',
            'count' => 0,
        ]);
    }

    protected function mapNotification(DatabaseNotification $notification): array
    {
        $data = (array) $notification->data;
        $type = (string) ($data['type'] ?? 'system.info');
        $level = (string) ($data['level'] ?? 'info');

        return [
            'id' => $notification->id,
            'type' => $type,
            'title' => (string) ($data['title'] ?? __('Notification')),
            'message' => (string) ($data['message'] ?? ''),
            'action_url' => $data['action_url'] ?? null,
            'entity_type' => $data['entity_type'] ?? null,
            'entity_id' => $data['entity_id'] ?? null,
            'level' => $level,
            'level_class' => $this->levelClass($level),
            'icon' => $this->iconForType($type, $level),
            'is_unread' => $notification->read_at === null,
            'created_at' => optional($notification->created_at)?->format('Y-m-d H:i:s'),
            'created_human' => optional($notification->created_at)?->diffForHumans(),
            'context' => $data['context'] ?? [],
        ];
    }

    protected function levelClass(string $level): string
    {
        return match ($level) {
            'success' => 'success',
            'warning' => 'warning',
            'danger' => 'danger',
            default => 'info',
        };
    }

    protected function iconForType(string $type, string $level): string
    {
        if (str_starts_with($type, 'ticket.')) {
            return 'ticket';
        }

        if (str_starts_with($type, 'seat_request.')) {
            return 'users-plus';
        }

        if (str_starts_with($type, 'billing.') || str_starts_with($type, 'subscription.')) {
            return 'credit-card';
        }

        if ($type === 'notice_board.published') {
            return 'speakerphone';
        }

        if ($type === 'user.invite_created') {
            return 'user-plus';
        }

        return match ($level) {
            'success' => 'circle-check',
            'warning' => 'alert-triangle',
            'danger' => 'alert-circle',
            default => 'bell',
        };
    }
}
