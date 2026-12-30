<?php

namespace App\Support;

use App\Models\MailSetting;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

class OutgoingMail
{
    /**
     * Send an email that goes with a panel notification. A site that cannot send email yet still works without it.
     */
    public static function send(User $recipient, Mailable $email): void
    {
        if (MailSetting::current() !== null) {
            Mail::to($recipient->email)->send($email);
        }
    }
}
