<?php

namespace App\Notifications;

use App\Models\Announcement;
use Illuminate\Notifications\Notification;

class AnnouncementPublished extends Notification
{
    public function __construct(private Announcement $announcement) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{kind: string, title: string, body: string, url: null}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'announcement',
            'title' => $this->announcement->title,
            'body' => $this->announcement->body,
            'url' => null,
        ];
    }
}
