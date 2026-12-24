<?php

namespace App\Notifications;

use App\Enums\UserRole;
use Illuminate\Notifications\Notification;

class RoleChanged extends Notification
{
    public function __construct(private UserRole $role) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{kind: string, title: string, body: string, url: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'account',
            'title' => 'Your account type changed',
            'body' => "You now have the {$this->role->label()} panel.",
            'url' => route($this->role->dashboardRoute(), absolute: false),
        ];
    }
}
