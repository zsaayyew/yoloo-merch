<?php

namespace App\Http\Requests\Admin\Content;

use Illuminate\Foundation\Http\FormRequest;

class SiteSettingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole('owner', 'admin') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'business_name' => ['required', 'string', 'max:120'],
            'contact_whatsapp' => ['required', 'string', 'max:30'],
            'contact_email' => ['required', 'email', 'max:180'],
            'instagram_handle' => ['required', 'regex:/^@[A-Za-z0-9._]{1,30}$/', 'max:32'],
            'contact_address' => ['required', 'string', 'max:500'],
            'business_hours' => ['required', 'string', 'max:600'],
            'home_hero_eyebrow' => ['required', 'string', 'max:100'],
            'home_hero_title' => ['required', 'string', 'max:180'],
            'home_hero_description' => ['required', 'string', 'max:500'],
            'home_intro_title' => ['required', 'string', 'max:180'],
            'home_intro_body' => ['required', 'string', 'max:1000'],
            'about_tagline' => ['required', 'string', 'max:180'],
            'about_paragraph_1' => ['required', 'string', 'max:1000'],
            'about_paragraph_2' => ['required', 'string', 'max:1000'],
        ];
    }
}
