<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

class NewUserRegistered extends Notification
{
    public function __construct(private User $user) {}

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
            'kind' => 'new-user',
            'title' => 'New user registered',
            'body' => "{$this->user->name} ({$this->user->email}) created an account.",
            'url' => route('admin.users.index', ['search' => $this->user->email], absolute: false),
        ];
    }
}
