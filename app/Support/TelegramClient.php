<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Sends messages to the owner's Telegram chat through their bot.
 */
class TelegramClient
{
    /** Telegram refuses longer messages. */
    private const int MAX_LENGTH = 4000;

    /**
     * Send a message and get the reason when it could not be sent. The bot token is part of the address, so the
     * exception, which has the address in it, must never be shown or logged.
     */
    public function send(string $message): ?string
    {
        $token = config('deploy.telegram.bot_token');
        $chatId = config('deploy.telegram.chat_id');

        if (blank($token) || blank($chatId)) {
            return 'TELEGRAM_BOT_TOKEN or TELEGRAM_CHAT_ID is not set.';
        }

        try {
            $response = Http::connectTimeout(5)->timeout(10)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => Str::limit($message, self::MAX_LENGTH),
                'link_preview_options' => ['is_disabled' => true],
            ]);
        } catch (ConnectionException) {
            return 'Telegram could not be reached.';
        }

        return $response->successful() ? null : 'Telegram refused the message: '.($response->json('description') ?? "HTTP {$response->status()}").'.';
    }
}
