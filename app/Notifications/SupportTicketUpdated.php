<?php

namespace App\Notifications;

use App\Enums\UserRole;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Notifications\Notification;

class SupportTicketUpdated extends Notification
{
    public function __construct(private SupportTicket $ticket, private string $title, private string $body) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @param  User  $notifiable
     * @return array{kind: string, title: string, body: string, url: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'support',
            'title' => $this->title,
            'body' => $this->body,
            'url' => route($notifiable->role === UserRole::Admin ? 'admin.support-tickets.show' : 'support.show', $this->ticket, absolute: false),
        ];
    }
}
