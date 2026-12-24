<?php

namespace App\Enums;

/**
 * Unencrypted SMTP is deliberately missing, because it would send the password in plain text.
 */
enum MailEncryption: string
{
    case Ssl = 'ssl';
    case StartTls = 'starttls';

    public function label(): string
    {
        return match ($this) {
            self::Ssl => 'SSL/TLS (usually port 465)',
            self::StartTls => 'STARTTLS (usually port 587)',
        };
    }

    public function scheme(): string
    {
        return match ($this) {
            self::Ssl => 'smtps',
            self::StartTls => 'smtp',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $encryption): array => ['value' => $encryption->value, 'label' => $encryption->label()],
            self::cases(),
        );
    }
}
