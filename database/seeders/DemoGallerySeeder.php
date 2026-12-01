<?php

namespace Database\Seeders;

use App\Models\GalleryCategory;
use App\Models\GalleryItem;
use App\Models\GalleryPhoto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Local sample gallery content. The public site can read and admins can edit these records. */
class DemoGallerySeeder extends Seeder
{
    private const EXAMPLES = [
        [
            'title' => 'Pin bulat custom',
            'category' => 'pin-bulat',
            'description' => 'Contoh pin bulat custom tampak depan dan belakang.',
            'image' => 'https://monkeyduo.com/cdn/shop/files/custom-pins-buttons-badges.jpg?v=1699792144&width=1500',
            'alt' => 'Contoh pin bulat custom tampak depan dan belakang',
        ],
        [
            'title' => 'Keychain akrilik',
            'category' => 'keychain-akrilik',
            'description' => 'Contoh keychain akrilik warna-warni dengan gantungan logam.',
            'image' => 'https://godomall-storage.cdn-nhncommerce.com/79df028c955294f0c57369f0afb4b4e0/goods/1000000019/image/detail/1000000019_detail_480.jpg',
            'alt' => 'Contoh keychain akrilik warna-warni dengan gantungan logam',
        ],
        [
            'title' => 'Stiker die-cut',
            'category' => 'stiker-die-cut',
            'description' => 'Contoh lembar stiker ilustrasi dengan potongan mengikuti bentuk desain.',
            'image' => 'https://djuqbvg97u5zb.cloudfront.net/bestatpri/images/product/sticker-sheets-main_03534605202502.jpg',
            'alt' => 'Contoh lembar stiker ilustrasi die-cut',
        ],
        [
            'title' => 'Bottle caps pin',
            'category' => 'bottle-caps-pin',
            'description' => 'Contoh pin yang menggunakan tutup botol sebagai badan pin.',
            'image' => 'https://content.instructables.com/FFM/FG9O/FYG86AAZ/FFMFG9OFYG86AAZ.jpg',
            'alt' => 'Contoh bottle cap yang dibuat menjadi pin',
        ],
    ];

    public function run(): void
    {
        foreach (self::EXAMPLES as $index => $example) {
            $category = GalleryCategory::query()->where('slug', $example['category'])->first();
            if (! $category) continue;

            $slug = Str::slug($example['title']);
            $item = GalleryItem::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'gallery_category_id' => $category->id,
                    'title' => $example['title'],
                    'description' => $example['description'],
                    'status' => 'published',
                    'sort_order' => $index + 1,
                ],
            );

            GalleryPhoto::query()->firstOrCreate(
                ['gallery_item_id' => $item->id, 'path' => $example['image']],
                ['alt_text' => $example['alt'], 'sort_order' => 0],
            );
        }

        $this->command?->info('Empat contoh album galeri lokal siap dikelola dari panel Admin.');
    }
}
