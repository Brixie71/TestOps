<?php

namespace App\Http\Controllers;

use App\Models\UserNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The signed-in recipient's own notification inbox.
 *
 * The bell is server-rendered with the page; this controller only supplies the
 * delta feed the page polls (so a new notification can toast and chime without
 * a reload), the single mark-as-read call, and the mark-all-read form target.
 * Every action is scoped to the authenticated recipient, never to an id taken
 * from the request body.
 */
class NotificationInboxController extends Controller
{
    /**
     * Newest unread-first slice of the recipient's inbox as JSON.
     *
     * `after` is the newest id the client already knows about; only newer
     * notifications are returned so polling never replays old ones.
     */
    public function feed(Request $request): JsonResponse
    {
        $user = $request->user();

        $after = max(0, (int) $request->query('after', 0));

        $items = $user->userNotifications()
            ->when($after > 0, fn (Builder $query) => $query->where('id', '>', $after))
            ->latest('id')
            ->take(5)
            ->get()
            ->reverse()
            ->values();

        return response()->json([
            'unread' => $user->userNotifications()->unread()->count(),
            'max_id' => (int) ($user->userNotifications()->max('id') ?? 0),
            'items' => $items->map(fn (UserNotification $notification): array => [
                'id' => (int) $notification->getKey(),
                'type' => $notification->type,
                'title' => $notification->title,
                'body' => $notification->body,
                'url' => $notification->url,
                'read_url' => route('notifications.read', $notification),
                'read' => ! $notification->isUnread(),
                'created_at' => $notification->created_at?->toIso8601String(),
            ])->all(),
        ]);
    }

    /**
     * Mark one of the recipient's notifications as read.
     */
    public function read(Request $request, UserNotification $notification): JsonResponse
    {
        abort_unless(
            (int) $notification->user_id === (int) $request->user()->getKey(),
            404,
        );

        $notification->markAsRead();

        return response()->json([
            'unread' => $request->user()->userNotifications()->unread()->count(),
        ]);
    }

    /**
     * Mark every unread notification of the recipient as read.
     */
    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->userNotifications()
            ->unread()
            ->update(['read_at' => now()]);

        return back()->with('status', 'All notifications marked as read.');
    }
}
