<?php

namespace App\Models;

use Database\Factories\MoneybagSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The Moneybag merchant account that receives payments. The table holds at most one row.
 */
#[Fillable(['base_url', 'api_key', 'is_active'])]
#[Hidden(['api_key'])]
class MoneybagSetting extends Model
{
    /** @use HasFactory<MoneybagSettingFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }

    public static function current(): ?self
    {
        return self::query()->first();
    }
}
