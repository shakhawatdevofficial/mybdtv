<?php

namespace App\Mail;

use App\Models\Campaign;
use App\Support\SubscriptionLink;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

class CampaignMail extends Mailable implements ShouldQueue
{
    use Queueable;

    /** @var array{subject: string, body: string, button_label: ?string, button_url: ?string} */
    private array $details;

    public function __construct(Campaign $campaign, private string $email)
    {
        $this->details = [
            'subject' => $campaign->subject,
            'body' => $campaign->body,
            'button_label' => $campaign->button_label,
            'button_url' => $campaign->button_url,
        ];
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->details['subject']);
    }

    /**
     * These headers give mail apps such as Gmail their own unsubscribe button.
     */
    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.SubscriptionLink::unsubscribe($this->email).'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.campaign', with: [
            'heading' => $this->details['subject'],
            'paragraphs' => preg_split('/\R\s*\R/', trim($this->details['body'])),
            'buttonLabel' => $this->details['button_label'],
            'buttonUrl' => $this->details['button_url'],
        ]);
    }
}
