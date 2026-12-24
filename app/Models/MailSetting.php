<?php

namespace App\Models;

use App\Enums\MailEncryption;
use Database\Factories\MailSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The SMTP account used for all outgoing email. The table holds at most one row.
 */
#[Fillable(['host', 'port', 'encryption', 'username', 'password', 'from_address', 'from_name'])]
#[Hidden(['password'])]
class MailSetting extends Model
{
    /** @use HasFactory<MailSettingFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'port' => 'integer',
            'encryption' => MailEncryption::class,
            'password' => 'encrypted',
        ];
    }

    public static function current(): ?self
    {
        return self::query()->first();
    }
}
