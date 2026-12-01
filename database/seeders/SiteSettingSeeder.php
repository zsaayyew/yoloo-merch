<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'business_name' => ['YOLOO Merch', 'general'],
            'contact_whatsapp' => ['+62 851-1131-0591', 'contact'],
            'contact_email' => ['yoloomerch@gmail.com', 'contact'],
            'instagram_handle' => ['@yoloo.merch', 'contact'],
            'contact_address' => ['Jl. Macan No.32B, Mamajang Dalam, Kec. Mamajang, Kota Makassar, Sulawesi Selatan 90132', 'contact'],
            'business_hours' => ["Senin–Sabtu: 08.00–21.00 WITA\nMinggu: Tutup", 'contact'],
            'home_hero_eyebrow' => ['Your Personal Merchandise Solution', 'homepage'],
            'home_hero_title' => ['Bawa idemu jadi merchandise.', 'homepage'],
            'home_hero_description' => ['Temukan pin, stiker, keychain, dan merchandise custom untuk kebutuhanmu.', 'homepage'],
            'home_intro_title' => ['Merchandise untuk ide yang ingin dibagikan.', 'homepage'],
            'home_intro_body' => ['YOLOO Merch menyediakan layanan pembuatan merchandise custom dan printing. Lihat produk yang tersedia dan informasi setiap pilihan melalui katalog.', 'homepage'],
            'about_tagline' => ['Solusi merchandise personal untuk setiap ide.', 'about'],
            'about_paragraph_1' => ['YOLOO Merch adalah layanan pembuatan merchandise yang berfokus pada solusi personal untuk kebutuhan brand, komunitas, maupun individu.', 'about'],
            'about_paragraph_2' => ['Kami menyediakan merchandise custom dan layanan printing. Pilihan produk dan variasi yang tersedia dapat dijelajahi melalui katalog.', 'about'],
        ];

        foreach ($settings as $key => [$value, $group]) {
            SiteSetting::firstOrCreate(['key' => $key], [
                'value' => $value,
                'label' => str($key)->replace('_', ' ')->title()->toString(),
                'group' => $group,
                'value_type' => 'text',
                'is_public' => true,
            ]);
        }
    }
}
