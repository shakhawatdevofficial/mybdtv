<?php

namespace App\Mail;

use App\Support\SubscriptionLink;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ConfirmSubscriptionMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(private string $email) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Confirm your '.config('app.name').' subscription');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.confirm-subscription', with: ['url' => SubscriptionLink::confirm($this->email)]);
    }
}
