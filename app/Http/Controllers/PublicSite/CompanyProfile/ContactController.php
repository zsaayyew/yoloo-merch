<?php

namespace App\Http\Controllers\PublicSite\CompanyProfile;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Database\QueryException;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function index(): View
    {
        try {
            $settings = SiteSetting::publicValues();
        } catch (QueryException $exception) {
            report($exception);
            $settings = [];
        }

        $handle = trim((string) ($settings['instagram_handle'] ?? '@yoloo.merch'));
        $handle = preg_match('/^@[A-Za-z0-9._]{1,30}$/', $handle) ? $handle : '';

        return view('public.contact.index', [
            'contactChannels' => [
                'whatsapp_number' => $settings['contact_whatsapp'] ?? '+62 851-1131-0591',
                'whatsapp_display' => $settings['contact_whatsapp'] ?? '+62 851-1131-0591',
                'instagram_url' => $handle ? 'https://www.instagram.com/'.ltrim($handle, '@').'/' : '',
                'instagram_handle' => $handle,
                'email' => $settings['contact_email'] ?? 'yoloomerch@gmail.com',
            ],
            'businessLocation' => [
                'address' => $settings['contact_address'] ?? 'Jl. Macan No.32B, Mamajang Dalam, Kec. Mamajang, Kota Makassar, Sulawesi Selatan 90132',
                'operating_hours' => $settings['business_hours'] ?? "Senin–Sabtu: 08.00–21.00 WITA\nMinggu: Tutup",
            ],
        ]);
    }
}
