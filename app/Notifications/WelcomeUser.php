<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class WelcomeUser extends Notification
{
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
            'title' => 'Welcome to '.config('app.name'),
            'body' => 'Your account is ready. You can add a photo on your profile page.',
            'url' => route('account.profile.edit', absolute: false),
        ];
    }
}
