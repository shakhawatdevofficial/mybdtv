<?php

namespace App\Http\Controllers\Admin;

use App\Actions\DeliverAnnouncement;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAnnouncementRequest;
use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/announcements', [
            'announcements' => Announcement::query()->latest('id')->limit(20)->get()
                ->map(fn (Announcement $announcement): array => [
                    'id' => $announcement->id,
                    'title' => $announcement->title,
                    'body' => $announcement->body,
                    'audience' => $announcement->audience?->label() ?? 'Everyone',
                    'recipients_count' => $announcement->recipients_count,
                    'sent_at' => $announcement->created_at->format('d M Y, h:i A'),
                ]),
            'roles' => UserRole::options(),
        ]);
    }

    /**
     * Delivery starts after the response, so it needs no queue worker and the admin does not wait for it.
     */
    public function store(StoreAnnouncementRequest $request, DeliverAnnouncement $deliverAnnouncement): RedirectResponse
    {
        $announcement = new Announcement($request->validated());
        $announcement->sender_id = $request->user()->id;
        $announcement->recipients_count = $announcement->recipients()->count();
        $announcement->save();

        defer(fn () => $deliverAnnouncement->handle($announcement));

        return back()->with('success', 'Announcement sent to '.Str::plural('user', $announcement->recipients_count, prependCount: true).'.');
    }

    /**
     * The database also deletes the notifications that users got from this announcement.
     */
    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return back()->with('success', 'Announcement deleted.');
    }
}
