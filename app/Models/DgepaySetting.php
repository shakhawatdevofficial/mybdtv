<?php

namespace App\Models;

use Database\Factories\DgepaySettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The Dgepay merchant account that receives payments. The table holds at most one row.
 */
#[Fillable(['base_url', 'client_id', 'client_secret', 'api_key', 'is_active'])]
#[Hidden(['client_secret', 'api_key'])]
class DgepaySetting extends Model
{
    /** @use HasFactory<DgepaySettingFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'client_secret' => 'encrypted',
            'api_key' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }

    public static function current(): ?self
    {
        return self::query()->first();
    }
}
