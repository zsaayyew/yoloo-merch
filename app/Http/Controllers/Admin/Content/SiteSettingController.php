<?php

namespace App\Http\Controllers\Admin\Content;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Content\SiteSettingRequest;
use App\Models\SiteSetting;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SiteSettingController extends Controller
{
    private const KEYS = [
        'business_name', 'contact_whatsapp', 'contact_email', 'instagram_handle', 'contact_address', 'business_hours',
        'home_hero_eyebrow', 'home_hero_title', 'home_hero_description', 'home_intro_title', 'home_intro_body',
        'about_tagline', 'about_paragraph_1', 'about_paragraph_2',
    ];

    public function edit(): View
    {
        return view('admin.content.site-settings.edit', ['settings' => SiteSetting::whereIn('key', self::KEYS)->pluck('value', 'key')->all()]);
    }

    public function update(SiteSettingRequest $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $request, $audit): void {
            foreach (self::KEYS as $key) {
                $setting = SiteSetting::query()->where('key', $key)->lockForUpdate()->first();
                $oldValue = $setting?->value;
                $setting ??= new SiteSetting(['key' => $key]);
                $setting->fill([
                    'value' => trim($data[$key]),
                    'label' => str($key)->replace('_', ' ')->title()->toString(),
                    'group' => str_starts_with($key, 'home_') ? 'homepage' : (str_starts_with($key, 'about_') ? 'about' : (str_starts_with($key, 'contact_') || $key === 'business_hours' ? 'contact' : 'general')),
                    'value_type' => 'text', 'is_public' => true, 'updated_by_user_id' => $request->user()->id,
                ])->save();

                if ($oldValue !== $setting->value) {
                    $audit->log('site_setting.updated', $setting, null, ['value' => ['old' => $oldValue, 'new' => $setting->value]]);
                }
            }
        });

        return back()->with('success', 'Informasi website berhasil diperbarui dan langsung tampil pada halaman publik.');
    }
}
