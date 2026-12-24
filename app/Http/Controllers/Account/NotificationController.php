<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Every lookup starts from the signed-in user, so nobody can reach another user's notifications.
 */
class NotificationController extends Controller
{
    private const int RECENT_LIMIT = 6;

    public function index(Request $request): Response|RedirectResponse
    {
        $onlyUnread = $request->boolean('unread');

        $notifications = $request->user()->notifications()
            ->when($onlyUnread, fn ($query) => $query->whereNull('read_at'))
            ->paginate(15)
            ->withQueryString();

        if ($notifications->isEmpty() && $notifications->currentPage() > 1) {
            return redirect($notifications->url($notifications->lastPage()))->with($request->session()->only(['success', 'error']));
        }

        return Inertia::render('account/notifications', [
            'notifications' => NotificationResource::collection($notifications),
            'onlyUnread' => $onlyUnread,
        ]);
    }

    /**
     * The bell asks for this regularly while a panel is open.
     */
    public function recent(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'unread' => $user->unreadNotifications()->count(),
            'items' => NotificationResource::collection($user->notifications()->limit(self::RECENT_LIMIT)->get())->resolve($request),
        ]);
    }

    public function read(Request $request, string $notification): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($notification);
        $notification->markAsRead();

        return $notification->data['url'] === null ? back() : redirect($notification->data['url']);
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }

    public function destroy(Request $request, string $notification): RedirectResponse
    {
        $request->user()->notifications()->findOrFail($notification)->delete();

        return back()->with('success', 'The notification has been deleted.');
    }

    public function clear(Request $request): RedirectResponse
    {
        $request->user()->notifications()->delete();

        return to_route('notifications.index')->with('success', 'All notifications have been deleted.');
    }
}
