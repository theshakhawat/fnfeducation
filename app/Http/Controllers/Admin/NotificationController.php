<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The signed-in admin's own notifications (new bookings, contact messages…).
 */
class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['status', 'type']);
        $user = $request->user();

        $notifications = $user->notifications()
            ->when(($filters['status'] ?? null) === 'unread', fn ($query) => $query->whereNull('read_at'))
            ->when(($filters['status'] ?? null) === 'read', fn ($query) => $query->whereNotNull('read_at'))
            ->when(in_array($filters['type'] ?? null, ['consultation', 'message'], true), fn ($query) => $query->where('data->type', $filters['type']))
            ->paginate(20)
            ->withQueryString()
            ->through(fn (DatabaseNotification $notification): array => $user->presentNotification($notification));

        return Inertia::render('Admin/Notifications/Index', [
            'notifications' => $notifications,
            'filters' => $filters,
            'counts' => [
                'all' => $user->notifications()->count(),
                'unread' => $user->unreadNotifications()->count(),
            ],
        ]);
    }

    /**
     * Mark the notification read and go to what it is about.
     */
    public function open(Request $request, string $notification): RedirectResponse
    {
        $record = $this->find($request, $notification);
        $record->markAsRead();

        return redirect($record->data['url'] ?? route('admin.notifications.index'));
    }

    public function markRead(Request $request, string $notification): RedirectResponse
    {
        $this->find($request, $notification)->markAsRead();

        return back();
    }

    public function markUnread(Request $request, string $notification): RedirectResponse
    {
        $this->find($request, $notification)->markAsUnread();

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }

    public function destroy(Request $request, string $notification): RedirectResponse
    {
        $this->find($request, $notification)->delete();

        return back()->with('success', 'Notification deleted.');
    }

    /**
     * Delete every notification, or only the read ones with ?only=read.
     */
    public function destroyAll(Request $request): RedirectResponse
    {
        $onlyRead = $request->query('only') === 'read';

        $request->user()->notifications()
            ->when($onlyRead, fn ($query) => $query->whereNotNull('read_at'))
            ->delete();

        return back()->with('success', $onlyRead ? 'Read notifications deleted.' : 'All notifications deleted.');
    }

    /**
     * A notification of the signed-in admin; another admin's notification is not found.
     */
    private function find(Request $request, string $id): DatabaseNotification
    {
        return $request->user()->notifications()->findOrFail($id);
    }
}
