<?php

namespace App\Http\Controllers;

use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $items = $user->inAppNotifications()
            ->with('relatedUser:id,name,profile_photo_path')
            ->latest('created_at')
            ->limit(15)
            ->get();

        return response()->json([
            'unread_count' => $user->inAppNotifications()->whereNull('read_at')->count(),
            'notifications' => $items->map(fn (UserNotification $notification): array => [
                'id' => $notification->id,
                'type' => $notification->type,
                'title' => $notification->title,
                'message' => $notification->message,
                'url' => $notification->url,
                'related_user_name' => $notification->relatedUser?->name,
                'profile_photo_url' => $notification->relatedUser?->profilePhotoUrl(),
                'is_read' => $notification->read_at !== null,
                'time' => $notification->created_at?->timezone(config('app.timezone'))->format('M j, g:i A'),
            ])->values(),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function markRead(Request $request, int $notificationId): JsonResponse
    {
        $notification = $request->user()->inAppNotifications()->findOrFail($notificationId);
        $notification->update(['read_at' => $notification->read_at ?? now()]);

        return response()->json([
            'success' => true,
            'unread_count' => $request->user()->inAppNotifications()->whereNull('read_at')->count(),
        ]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $request->user()->inAppNotifications()->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['success' => true, 'unread_count' => 0]);
    }
}
