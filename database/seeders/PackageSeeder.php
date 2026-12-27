<?php

namespace Database\Seeders;

use App\Models\Package;
use Illuminate\Database\Seeder;

/**
 * Adds the first packages. It leaves existing packages alone, so it is safe to run again.
 */
class PackageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (Package::query()->exists()) {
            return;
        }

        Package::query()->create([
            'name' => 'Basic',
            'description' => 'Basic entertainment package.',
            'price' => 200,
            'months' => 3,
            'channel_count' => 100,
            'device_count' => 1,
        ]);

        Package::query()->create([
            'name' => 'Standard',
            'description' => 'Family entertainment package.',
            'price' => 200,
            'months' => 3,
            'channel_count' => 150,
            'device_count' => 2,
            'is_featured' => true,
        ]);
    }
}
