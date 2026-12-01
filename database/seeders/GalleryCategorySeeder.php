<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class GalleryCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['Pin Bulat', 'Keychain Akrilik', 'Stiker Die-Cut', 'Bottle Caps Pin'] as $index => $name) {
            \App\Models\GalleryCategory::query()->firstOrCreate(
                ['slug' => \Illuminate\Support\Str::slug($name)],
                ['name' => $name, 'is_active' => true, 'sort_order' => $index + 1],
            );
        }
    }
}
