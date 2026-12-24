<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class SignInDetailsChanged extends Notification
{
    public function __construct(private string $whatChanged) {}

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
            'kind' => 'security',
            'title' => 'Sign-in details changed',
            'body' => "{$this->whatChanged} If you did not expect this, change your password and contact support.",
            'url' => route('account.password.edit', absolute: false),
        ];
    }
}
