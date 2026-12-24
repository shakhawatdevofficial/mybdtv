<?php

namespace App\Listeners;

use App\Support\SubscriptionLink;
use Illuminate\Mail\Events\MessageSending;

/**
 * Completes the branded template of every outgoing email with the logo and the recipient's own unsubscribe link.
 */
class BrandOutgoingMail
{
    /** The template uses this in place of the link, because it does not know the recipient. */
    private const string LINK_PLACEHOLDER = 'unsubscribe-url-placeholder';

    private const string LOGO_NAME = 'mybdtv-logo';

    public function handle(MessageSending $event): void
    {
        $message = $event->message;
        $recipient = $message->getTo()[0] ?? null;

        if ($recipient === null) {
            return;
        }

        $link = SubscriptionLink::unsubscribe($recipient->getAddress());
        $html = $message->getHtmlBody();
        $text = $message->getTextBody();

        if (is_string($html)) {
            $message->html(str_replace(self::LINK_PLACEHOLDER, e($link), $html));

            if (str_contains($html, 'cid:'.self::LOGO_NAME)) {
                $message->embedFromPath(public_path('images/mail-logo.png'), self::LOGO_NAME, 'image/png');
            }
        }

        if (is_string($text)) {
            $message->text(str_replace(self::LINK_PLACEHOLDER, $link, $text));
        }
    }
}
