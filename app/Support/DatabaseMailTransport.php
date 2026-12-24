<?php

namespace App\Support;

use App\Models\MailSetting;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Symfony\Component\Mailer\Transport\TransportInterface;

class DatabaseMailTransport
{
    private const int TIMEOUT_SECONDS = 10;

    /** When the settings in use were saved, or null while no email has been sent. */
    private static ?string $loadedVersion = null;

    /**
     * Build the SMTP connection from the saved mail settings. This runs only when an email is about to be sent.
     */
    public static function create(MailManager $mail): TransportInterface
    {
        $setting = MailSetting::current()
            ?? throw new RuntimeException('Email cannot be sent until the mail settings are saved in the admin panel.');

        self::$loadedVersion = self::savedVersion();

        // The mailer reads its sender from the config right after the transport is created.
        config(['mail.from' => ['address' => $setting->from_address, 'name' => $setting->from_name]]);

        return $mail->createSymfonyTransport([
            'transport' => 'smtp',
            'scheme' => $setting->encryption->scheme(),
            'require_tls' => true,
            'host' => $setting->host,
            'port' => $setting->port,
            'username' => $setting->username,
            'password' => $setting->password,
            'timeout' => self::TIMEOUT_SECONDS,
            'local_domain' => parse_url(config('app.url'), PHP_URL_HOST),
        ]);
    }

    /**
     * A queue worker lives long and keeps its connection, so it must notice when an admin saves other settings.
     */
    public static function forgetWhenSettingsChanged(): void
    {
        if (self::$loadedVersion !== null && self::$loadedVersion !== self::savedVersion()) {
            Mail::purge('database');
            self::$loadedVersion = null;
        }
    }

    private static function savedVersion(): ?string
    {
        return MailSetting::query()->toBase()->value('updated_at');
    }
}
