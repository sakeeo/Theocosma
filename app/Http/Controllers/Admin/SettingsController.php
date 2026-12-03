<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Services\Media\MediaUsageService;
use App\Settings\CompanySettings;
use App\Settings\GeneralSettings;
use App\Settings\SeoDefaultSettings;
use App\Settings\SocialSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Spatie\LaravelSettings\Settings;

class SettingsController extends Controller
{
    public function __construct(
        private readonly MediaUsageService $mediaUsageService,
    ) {}

    /**
     * @var array<string, array{label: string, class: class-string<Settings>}>
     */
    private const GROUPS = [
        'general' => [
            'label' => 'General',
            'class' => GeneralSettings::class,
        ],
        'company' => [
            'label' => 'Company',
            'class' => CompanySettings::class,
        ],
        'social' => [
            'label' => 'Social',
            'class' => SocialSettings::class,
        ],
        'seo' => [
            'label' => 'SEO Defaults',
            'class' => SeoDefaultSettings::class,
        ],
    ];

    public function edit(?string $group = 'general'): View
    {
        $activeGroup = $this->normalizeGroup($group);
        $settings = $this->resolveSettings($activeGroup);

        return view('admin.settings.edit', [
            'activeGroup' => $activeGroup,
            'groups' => self::GROUPS,
            'settings' => $settings,
        ]);
    }

    public function update(UpdateSettingsRequest $request, ?string $group = 'general'): RedirectResponse
    {
        $activeGroup = $this->normalizeGroup($group);
        $validated = $request->validated();

        match ($activeGroup) {
            'general' => $this->saveGeneral($validated),
            'company' => $this->saveCompany($validated),
            'social' => $this->saveSocial($validated),
            'seo' => $this->saveSeo($validated),
            default => abort(404),
        };

        activity('settings')
            ->causedBy($request->user())
            ->withProperties(['group' => $activeGroup])
            ->log('updated');

        return redirect()
            ->route('admin.settings.index', ['group' => $activeGroup])
            ->with('status', self::GROUPS[$activeGroup]['label'].' settings updated.');
    }

    private function normalizeGroup(?string $group): string
    {
        $resolved = $group !== null && $group !== '' ? $group : 'general';

        if (! array_key_exists($resolved, self::GROUPS)) {
            abort(404);
        }

        return $resolved;
    }

    private function resolveSettings(string $group): Settings
    {
        return app(self::GROUPS[$group]['class']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveGeneral(array $data): void
    {
        $settings = app(GeneralSettings::class);
        $settings->site_name = (string) $data['site_name'];
        $settings->site_tagline = isset($data['site_tagline']) ? (string) $data['site_tagline'] : null;
        $settings->logo_media_id = isset($data['logo_media_id']) ? (int) $data['logo_media_id'] : null;
        $settings->logo_dark_media_id = isset($data['logo_dark_media_id']) ? (int) $data['logo_dark_media_id'] : null;
        $settings->favicon_media_id = isset($data['favicon_media_id']) ? (int) $data['favicon_media_id'] : null;
        $settings->default_locale = (string) $data['default_locale'];
        $settings->timezone = (string) $data['timezone'];
        $settings->save();

        $this->mediaUsageService->sync('settings:general', 1, [
            'logo_media_id' => $settings->logo_media_id,
            'logo_dark_media_id' => $settings->logo_dark_media_id,
            'favicon_media_id' => $settings->favicon_media_id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveCompany(array $data): void
    {
        $settings = app(CompanySettings::class);
        $settings->company_legal_name = isset($data['company_legal_name']) ? (string) $data['company_legal_name'] : null;
        $settings->company_email = isset($data['company_email']) ? (string) $data['company_email'] : null;
        $settings->company_phone = isset($data['company_phone']) ? (string) $data['company_phone'] : null;
        $settings->company_whatsapp = isset($data['company_whatsapp']) ? (string) $data['company_whatsapp'] : null;
        $settings->company_address = isset($data['company_address']) ? (string) $data['company_address'] : null;
        $settings->business_description = isset($data['business_description']) ? (string) $data['business_description'] : null;
        $settings->operating_hours = isset($data['operating_hours']) ? (string) $data['operating_hours'] : null;
        $settings->save();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveSocial(array $data): void
    {
        $settings = app(SocialSettings::class);
        $settings->instagram_url = isset($data['instagram_url']) ? (string) $data['instagram_url'] : null;
        $settings->linkedin_url = isset($data['linkedin_url']) ? (string) $data['linkedin_url'] : null;
        $settings->facebook_url = isset($data['facebook_url']) ? (string) $data['facebook_url'] : null;
        $settings->youtube_url = isset($data['youtube_url']) ? (string) $data['youtube_url'] : null;
        $settings->x_url = isset($data['x_url']) ? (string) $data['x_url'] : null;
        $settings->tiktok_url = isset($data['tiktok_url']) ? (string) $data['tiktok_url'] : null;
        $settings->save();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveSeo(array $data): void
    {
        $settings = app(SeoDefaultSettings::class);
        $settings->default_meta_title_suffix = isset($data['default_meta_title_suffix']) ? (string) $data['default_meta_title_suffix'] : null;
        $settings->default_meta_description = isset($data['default_meta_description']) ? (string) $data['default_meta_description'] : null;
        $settings->default_og_media_id = isset($data['default_og_media_id']) ? (int) $data['default_og_media_id'] : null;
        $settings->robots_txt_custom_rules = isset($data['robots_txt_custom_rules']) ? (string) $data['robots_txt_custom_rules'] : null;
        $settings->save();

        $this->mediaUsageService->sync('settings:seo', 1, [
            'default_og_media_id' => $settings->default_og_media_id,
        ]);
    }
}
