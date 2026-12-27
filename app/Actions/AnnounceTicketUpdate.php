<?php

namespace App\Actions;

use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Mail\SupportTicketMail;
use App\Models\MailSetting;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\SupportTicketUpdated;
use Illuminate\Support\Facades\Mail;

/**
 * Tells the other side of a ticket what happened. The panel shows it at once, and email goes through the queue.
 */
class AnnounceTicketUpdate
{
    public function waitsForSupport(SupportTicket $ticket, User $sender, string $message, bool $isNew): void
    {
        $title = $isNew ? "New support ticket #{$ticket->id}" : "New reply on ticket #{$ticket->id}";

        User::query()
            ->where('role', UserRole::Admin)
            ->where('is_active', true)
            ->get()
            ->each(function (User $admin) use ($ticket, $sender, $message, $title): void {
                $admin->notify(new SupportTicketUpdated($ticket, $title, "{$sender->name} ({$sender->role->label()}): {$ticket->subject}"));
                $this->email($admin, new SupportTicketMail(
                    ticket: $ticket,
                    heading: $title,
                    from: "{$sender->name} ({$sender->role->label()})",
                    url: route('admin.support-tickets.show', $ticket),
                    message: $message,
                ));
            });
    }

    public function answered(SupportTicket $ticket, string $message): void
    {
        $this->tellOwner($ticket, "Reply to your ticket #{$ticket->id}", "Our support team answered: {$ticket->subject}", $message);
    }

    public function statusChanged(SupportTicket $ticket): void
    {
        $status = $ticket->status->label();

        if ($ticket->status === TicketStatus::Closed) {
            $this->tellOwner($ticket, "Your ticket #{$ticket->id} is closed", "Closed: {$ticket->subject}");

            return;
        }

        $ticket->user->notify(new SupportTicketUpdated($ticket, "Your ticket #{$ticket->id} is now {$status}", $ticket->subject));
    }

    private function tellOwner(SupportTicket $ticket, string $title, string $summary, ?string $message = null): void
    {
        $ticket->user->notify(new SupportTicketUpdated($ticket, $title, $summary));
        $this->email($ticket->user, new SupportTicketMail(
            ticket: $ticket,
            heading: $title,
            from: config('app.name').' Support',
            url: route('support.show', $ticket),
            message: $message,
        ));
    }

    /**
     * A site that cannot send email yet still has working tickets. The panel notification is there either way.
     */
    private function email(User $recipient, SupportTicketMail $email): void
    {
        if (MailSetting::current() !== null) {
            Mail::to($recipient->email)->send($email);
        }
    }
}
