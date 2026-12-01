<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Local only: sample catalog content for public website reviews.
 * Prices and names are demos, not YOLOO Merch business data.
 * Run with: php artisan db:seed --class=DemoPublicContentSeeder
 */
class DemoPublicContentSeeder extends Seeder
{
    private const PRODUCTS = [
        'demo-stiker-karakter-original' => [
            'name' => 'Stiker Karakter Original', 'category' => 'sticker', 'model' => 'fixed', 'price' => 5000, 'minimum' => 10,
            'description' => 'DEMO lokal untuk pengujian katalog. Harga simulasi, bukan harga bisnis.', 'specifications' => [],
        ],
        'demo-stiker-kiss-cut-seri-maskot' => [
            'name' => 'Stiker Kiss Cut Seri Maskot', 'category' => 'sticker', 'model' => 'calculator', 'price' => 4500, 'minimum' => 10,
            'description' => 'DEMO lokal untuk pengujian katalog. Harga simulasi, bukan harga bisnis.', 'specifications' => [],
            'options' => ['Ukuran' => ['5 cm', '7 cm'], 'Finishing' => ['Standar', 'Laminasi matte', 'Laminasi glossy']],
        ],
        'demo-pin-button-tema-space' => [
            'name' => 'Pin Button Tema Space', 'category' => 'pin', 'model' => 'fixed', 'price' => 12000, 'minimum' => 5,
            'description' => 'DEMO lokal untuk pengujian katalog. Harga simulasi, bukan harga bisnis.', 'specifications' => ['Ukuran' => '44 mm'],
        ],
        'demo-bottle-caps-unik' => [
            'name' => 'Bottle Caps Unik', 'category' => 'merchandise-lainnya', 'model' => 'fixed', 'price' => 10000, 'minimum' => 5,
            'description' => 'DEMO lokal untuk pengujian katalog. Harga simulasi, bukan harga bisnis.', 'specifications' => [],
        ],
        'demo-chained-acrylic-keychain' => [
            'name' => 'Chained Acrylic Keychain', 'category' => 'acrylic-keychain', 'model' => 'calculator', 'price' => 25000, 'minimum' => 1,
            'description' => 'DEMO lokal untuk pengujian katalog. Harga simulasi, bukan harga bisnis.', 'specifications' => [],
            'options' => ['Ukuran' => ['4x4 cm', '5x5 cm', '6x6 cm'], 'Ketebalan' => ['2 mm', '3 mm'], 'Rantai' => ['Standar', 'Premium']],
        ],
        'demo-paket-merchandise-custom' => [
            'name' => 'Paket Merchandise Custom', 'category' => 'merchandise-lainnya', 'model' => 'quotation', 'price' => null, 'minimum' => null,
            'description' => 'DEMO lokal. Minta penawaran untuk paket merchandise custom; bukan data bisnis nyata.', 'specifications' => [],
            'direct' => false,
        ],
        'demo-art-print-a3-full-color' => [
            'name' => 'Art Print A3 Full Color', 'category' => 'printing', 'model' => 'starting_from', 'price' => 25000, 'minimum' => 1,
            'description' => 'DEMO lokal untuk pengujian katalog. Harga simulasi, bukan harga bisnis.', 'specifications' => ['Ukuran' => 'A3'],
        ],
    ];

    private const CATEGORIES = [
        'sticker' => 'Sticker',
        'pin' => 'Pin',
        'acrylic-keychain' => 'Acrylic/Keychain',
        'printing' => 'Printing',
        'merchandise-lainnya' => 'Merchandise Lainnya',
    ];

    public function run(): void
    {
        if (! DB::getSchemaBuilder()->hasColumns('products', ['category_id', 'name', 'slug', 'price_model', 'allows_direct_purchase', 'status'])
            || ! DB::getSchemaBuilder()->hasColumns('pricing_configurations', ['product_id', 'price_model', 'base_price', 'config', 'version', 'effective_date', 'status'])) {
            $this->command?->error('Schema CAT belum memiliki kolom yang dibutuhkan. Seeder demo tidak dijalankan.');

            return;
        }

        $this->createPlaceholders();
        $categoryIds = [];
        foreach (self::CATEGORIES as $slug => $name) {
            $category = DB::table('categories')->where('slug', $slug)->orWhere('name', $name)->first();
            if ($category) {
                DB::table('categories')->where('id', $category->id)->update([
                    'is_active' => true,
                    'updated_at' => now(),
                ]);
                $categoryIds[$slug] = $category->id;
            } else {
                $categoryIds[$slug] = DB::table('categories')->insertGetId([
                    'name' => $name,
                    'slug' => $slug,
                    'description' => 'Kategori untuk konten demo lokal.',
                    'is_active' => true,
                    'sort_order' => 900,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        foreach (self::PRODUCTS as $slug => $product) {
            $categoryId = $categoryIds[$product['category']];
            $this->upsert('products', ['slug' => $slug], [
                'category_id' => $categoryId,
                'name' => $product['name'],
                'description' => $product['description'],
                'specifications' => json_encode($product['specifications'], JSON_UNESCAPED_UNICODE),
                'price_model' => $product['model'],
                'allows_direct_purchase' => $product['direct'] ?? true,
                'status' => 'active',
            ]);
            $productId = (int) DB::table('products')->where('slug', $slug)->value('id');

            if ($product['price'] !== null) {
                $this->upsert('pricing_configurations',
                    ['product_id' => $productId, 'version' => 1],
                    [
                        'price_model' => $product['model'],
                        'status' => 'active',
                        'effective_date' => now()->toDateString(),
                        'base_price' => $product['price'],
                        'config' => json_encode(['minimum_quantity' => $product['minimum']], JSON_UNESCAPED_UNICODE),
                    ],
                );
            }

            $this->syncOptions($productId, $product['options'] ?? []);

            $path = "demo-public-content/{$slug}.svg";
            $this->upsert('product_images',
                ['product_id' => $productId, 'path' => $path],
                [
                    'alt_text' => "Ilustrasi demo {$product['name']}",
                    'is_primary' => true,
                    'sort_order' => 0,
                ],
            );
        }

        $this->command?->info('Data katalog demo siap: 5 kategori, 7 produk, 7 placeholder gambar. Galeri dan ulasan perlu schema ADM.');
    }

    private function syncOptions(int $productId, array $options): void
    {
        $groupOrder = 0;
        foreach ($options as $groupName => $labels) {
            $groupOrder++;
            $group = DB::table('option_groups')->where('product_id', $productId)->where('name', $groupName)->first();
            $groupId = $group?->id ?? DB::table('option_groups')->insertGetId([
                'product_id' => $productId, 'name' => $groupName, 'is_required' => true, 'sort_order' => $groupOrder,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($group) {
                DB::table('option_groups')->where('id', $groupId)->update(['is_required' => true, 'sort_order' => $groupOrder, 'updated_at' => now()]);
            }

            foreach ($labels as $valueOrder => $label) {
                $value = DB::table('option_values')->where('option_group_id', $groupId)->where('label', $label)->first();
                $data = ['is_active' => true, 'sort_order' => $valueOrder + 1, 'forbidden_combinations' => null, 'updated_at' => now()];
                if ($value) {
                    DB::table('option_values')->where('id', $value->id)->update($data);
                } else {
                    DB::table('option_values')->insert($data + [
                        'option_group_id' => $groupId, 'label' => $label, 'created_at' => now(),
                    ]);
                }
            }
        }
    }

    private function upsert(string $table, array $keys, array $values): void
    {
        $row = DB::table($table)->where($keys)->first();
        $values['updated_at'] = now();

        if ($row) {
            DB::table($table)->where('id', $row->id)->update($values);

            return;
        }

        DB::table($table)->insert($keys + $values + ['created_at' => now()]);
    }

    private function createPlaceholders(): void
    {
        $palette = [
            'demo-stiker-karakter-original' => ['#F9C74F', '#17324D', 'STIKER ORIGINAL'],
            'demo-stiker-kiss-cut-seri-maskot' => ['#90BE6D', '#183B32', 'KISS CUT MASKOT'],
            'demo-pin-button-tema-space' => ['#577590', '#FFFFFF', 'PIN TEMA SPACE'],
            'demo-bottle-caps-unik' => ['#F9844A', '#3A1D16', 'BOTTLE CAPS'],
            'demo-chained-acrylic-keychain' => ['#B8A1E3', '#25183D', 'ACRYLIC KEYCHAIN'],
            'demo-paket-merchandise-custom' => ['#43AA8B', '#102D26', 'PAKET CUSTOM'],
            'demo-art-print-a3-full-color' => ['#F28482', '#3B1B2B', 'ART PRINT A3'],
        ];

        foreach ($palette as $slug => [$background, $foreground, $label]) {
            $path = "demo-public-content/{$slug}.svg";
            if (Storage::disk('public')->exists($path)) {
                continue;
            }

            $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 600" role="img" aria-label="DEMO '.$label.'">'
                .'<rect width="800" height="600" fill="'.$background.'"/><circle cx="400" cy="245" r="125" fill="'.$foreground.'" opacity=".12"/>'
                .'<text x="400" y="240" text-anchor="middle" font-family="Arial,sans-serif" font-size="42" font-weight="700" fill="'.$foreground.'">DEMO</text>'
                .'<text x="400" y="315" text-anchor="middle" font-family="Arial,sans-serif" font-size="27" font-weight="700" fill="'.$foreground.'">'.$label.'</text></svg>';
            Storage::disk('public')->put($path, $svg);
        }
    }
}
