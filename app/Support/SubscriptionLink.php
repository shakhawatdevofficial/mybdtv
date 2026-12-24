<?php

namespace App\Support;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Signed links that work without signing in and cannot be made up for someone else's address.
 */
class SubscriptionLink
{
    private const int CONFIRM_DAYS = 7;

    public static function confirm(string $email): string
    {
        return URL::temporarySignedRoute('subscription.confirm', now()->addDays(self::CONFIRM_DAYS), ['email' => Str::lower($email)]);
    }

    /**
     * This link never expires, because old emails must stay unsubscribable.
     */
    public static function unsubscribe(string $email): string
    {
        return URL::signedRoute('subscription.unsubscribe', ['email' => Str::lower($email)]);
    }
}
