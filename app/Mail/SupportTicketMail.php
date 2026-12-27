<?php

namespace App\Mail;

use App\Models\SupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Keeps plain values instead of the ticket, so that the email shows what was true when it was written.
 */
class SupportTicketMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    /** @var array<string, string|null> */
    private array $details;

    public function __construct(SupportTicket $ticket, string $heading, string $from, string $url, ?string $message = null)
    {
        $this->details = [
            'heading' => $heading,
            'number' => "#{$ticket->id}",
            'ticketSubject' => $ticket->subject,
            'status' => $ticket->status->value,
            'statusLabel' => $ticket->status->label(),
            'sender' => $from,
            'sentAt' => now()->format('d M Y, h:i A'),
            'body' => $message,
            'url' => $url,
        ];
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->details['heading']}: {$this->details['ticketSubject']}");
    }

    public function content(): Content
    {
        return new Content(text: 'mail.support-ticket-text', markdown: 'mail.support-ticket', with: $this->details);
    }
}
