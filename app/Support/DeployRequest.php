<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Remembers that new code is waiting. A file is used because it also works while the database is being changed.
 */
class DeployRequest
{
    private const string FILE = 'deploy-requested';

    public static function add(): void
    {
        Storage::disk('local')->put(self::FILE, now()->toIso8601String());
    }

    public static function isWaiting(): bool
    {
        return Storage::disk('local')->exists(self::FILE);
    }

    public static function clear(): void
    {
        Storage::disk('local')->delete(self::FILE);
    }
}
