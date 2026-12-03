<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.manage') ?? false;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $group = $this->resolvedGroup();

        return match ($group) {
            'general' => [
                'site_name' => ['required', 'string', 'max:255'],
                'site_tagline' => ['nullable', 'string', 'max:255'],
                'logo_media_id' => ['nullable', 'integer', 'min:1'],
                'logo_dark_media_id' => ['nullable', 'integer', 'min:1'],
                'favicon_media_id' => ['nullable', 'integer', 'min:1'],
                'default_locale' => ['required', 'string', 'max:10'],
                'timezone' => ['required', 'string', 'timezone:all'],
            ],
            'company' => [
                'company_legal_name' => ['nullable', 'string', 'max:255'],
                'company_email' => ['nullable', 'email', 'max:255'],
                'company_phone' => ['nullable', 'string', 'max:50'],
                'company_whatsapp' => ['nullable', 'string', 'max:50'],
                'company_address' => ['nullable', 'string', 'max:2000'],
                'business_description' => ['nullable', 'string', 'max:5000'],
                'operating_hours' => ['nullable', 'string', 'max:500'],
            ],
            'social' => [
                'instagram_url' => ['nullable', 'url:http,https', 'max:2048'],
                'linkedin_url' => ['nullable', 'url:http,https', 'max:2048'],
                'facebook_url' => ['nullable', 'url:http,https', 'max:2048'],
                'youtube_url' => ['nullable', 'url:http,https', 'max:2048'],
                'x_url' => ['nullable', 'url:http,https', 'max:2048'],
                'tiktok_url' => ['nullable', 'url:http,https', 'max:2048'],
            ],
            'seo' => [
                'default_meta_title_suffix' => ['nullable', 'string', 'max:100'],
                'default_meta_description' => ['nullable', 'string', 'max:500'],
                'default_og_media_id' => ['nullable', 'integer', 'min:1'],
                'robots_txt_custom_rules' => ['nullable', 'string', 'max:5000'],
            ],
            default => [],
        };
    }

    public function resolvedGroup(): string
    {
        $group = $this->route('group');

        return is_string($group) && $group !== '' ? $group : 'general';
    }
}
