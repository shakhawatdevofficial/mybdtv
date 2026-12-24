<?php

namespace App\Models;

use Database\Factories\SmsSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The GenNet account used for all outgoing SMS. The table holds at most one row.
 */
#[Fillable(['base_url', 'sid', 'api_token', 'is_active'])]
#[Hidden(['api_token'])]
class SmsSetting extends Model
{
    /** @use HasFactory<SmsSettingFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'api_token' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }

    public static function current(): ?self
    {
        return self::query()->first();
    }
}
