<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificationController extends Controller
{
    use ApiResponse;

    /**
     * Get authenticated user's notifications.
     */
    public function index(Request $request)
    {
        $perPage = min(
            max((int) $request->input('per_page', 15), 1),
            50
        );

        $notifications = $request->user()
            ->notifications()
            ->latest()
            ->paginate($perPage);

        return $this->paginated(
            $notifications,
            $notifications->getCollection()->map(
                fn ($notification) => $this->formatNotification($notification)
            ),
            'Notifications retrieved successfully.'
        );
    }

    /**
     * Get unread notification count.
     */
    public function unreadCount(Request $request)
    {
        $count = $request->user()
            ->unreadNotifications()
            ->count();

        return $this->success(
            ['count' => $count],
            'Unread notification count retrieved successfully.'
        );
    }

    /**
     * Mark one notification as read.
     */
    public function markAsRead(
        Request $request,
        string $id
    ) {
        $notification = $request->user()
            ->notifications()
            ->whereKey($id)
            ->first();

        if (!$notification) {
            return $this->error(
                'Notification not found.',
                [],
                404
            );
        }

        $notification->markAsRead();

        return $this->success(
            $this->formatNotification($notification->fresh()),
            'Notification marked as read.'
        );
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllAsRead(Request $request)
    {
        $request->user()
            ->unreadNotifications()
            ->update([
                'read_at' => now(),
            ]);

        return $this->success(
            null,
            'All notifications marked as read.'
        );
    }

    /**
     * Delete one notification.
     */
    public function destroy(
        Request $request,
        string $id
    ) {
        $notification = $request->user()
            ->notifications()
            ->whereKey($id)
            ->first();

        if (!$notification) {
            return $this->error(
                'Notification not found.',
                [],
                404
            );
        }

        $notification->delete();

        return $this->success(
            null,
            'Notification deleted successfully.'
        );
    }

    /**
     * Format notification response.
     */
    private function formatNotification(
        DatabaseNotification $notification
    ): array {
        return [
            'id' => $notification->id,
            'type' => $notification->type,
            'data' => $notification->data,
            'read_at' => $notification->read_at,
            'is_read' => $notification->read_at !== null,
            'created_at' => $notification->created_at,
        ];
    }
}
