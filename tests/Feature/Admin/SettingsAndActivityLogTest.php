<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Settings\CompanySettings;
use App\Settings\GeneralSettings;
use App\Settings\SeoDefaultSettings;
use App\Settings\SocialSettings;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class SettingsAndActivityLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_can_update_general_company_social_and_seo_settings_and_logs_activity(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');

        $this->actingAs($admin);

        // General settings
        $this->get(route('admin.settings.index', ['group' => 'general']))
            ->assertOk()
            ->assertSee('General');

        $this->put(route('admin.settings.update', ['group' => 'general']), [
            'site_name' => 'Acme Corporation',
            'site_tagline' => 'Building the future',
            'logo_media_id' => 10,
            'logo_dark_media_id' => 11,
            'favicon_media_id' => 12,
            'default_locale' => 'id',
            'timezone' => 'Asia/Jakarta',
        ])->assertRedirect(route('admin.settings.index', ['group' => 'general']));

        $general = app(GeneralSettings::class);
        $this->assertSame('Acme Corporation', $general->site_name);
        $this->assertSame('Building the future', $general->site_tagline);
        $this->assertSame(10, $general->logo_media_id);
        $this->assertSame(11, $general->logo_dark_media_id);
        $this->assertSame(12, $general->favicon_media_id);
        $this->assertSame('id', $general->default_locale);
        $this->assertSame('Asia/Jakarta', $general->timezone);

        // Company settings
        $this->get(route('admin.settings.index', ['group' => 'company']))
            ->assertOk();

        $this->put(route('admin.settings.update', ['group' => 'company']), [
            'company_legal_name' => 'PT Acme Indonesia Tbk',
            'company_email' => 'hello@acme.co.id',
            'company_phone' => '+62 21 555 1234',
            'company_whatsapp' => '+62 812 3456 7890',
            'company_address' => 'Jl. Sudirman No. 1, Jakarta',
            'business_description' => 'Enterprise technology solutions.',
            'operating_hours' => 'Mon-Fri 09:00-17:00 WIB',
        ])->assertRedirect(route('admin.settings.index', ['group' => 'company']));

        $company = app(CompanySettings::class);
        $this->assertSame('PT Acme Indonesia Tbk', $company->company_legal_name);
        $this->assertSame('hello@acme.co.id', $company->company_email);
        $this->assertSame('+62 21 555 1234', $company->company_phone);
        $this->assertSame('+62 812 3456 7890', $company->company_whatsapp);
        $this->assertSame('Jl. Sudirman No. 1, Jakarta', $company->company_address);
        $this->assertSame('Enterprise technology solutions.', $company->business_description);
        $this->assertSame('Mon-Fri 09:00-17:00 WIB', $company->operating_hours);

        // Social settings
        $this->get(route('admin.settings.index', ['group' => 'social']))
            ->assertOk();

        $this->put(route('admin.settings.update', ['group' => 'social']), [
            'instagram_url' => 'https://instagram.com/acme',
            'linkedin_url' => 'https://linkedin.com/company/acme',
            'facebook_url' => 'https://facebook.com/acme',
            'youtube_url' => 'https://youtube.com/@acme',
            'x_url' => 'https://x.com/acme',
            'tiktok_url' => 'https://tiktok.com/@acme',
        ])->assertRedirect(route('admin.settings.index', ['group' => 'social']));

        $social = app(SocialSettings::class);
        $this->assertSame('https://instagram.com/acme', $social->instagram_url);
        $this->assertSame('https://linkedin.com/company/acme', $social->linkedin_url);
        $this->assertSame('https://facebook.com/acme', $social->facebook_url);
        $this->assertSame('https://youtube.com/@acme', $social->youtube_url);
        $this->assertSame('https://x.com/acme', $social->x_url);
        $this->assertSame('https://tiktok.com/@acme', $social->tiktok_url);

        // SEO Default settings
        $this->get(route('admin.settings.index', ['group' => 'seo']))
            ->assertOk();

        $this->put(route('admin.settings.update', ['group' => 'seo']), [
            'default_meta_title_suffix' => '| Acme Corp',
            'default_meta_description' => 'Official website of Acme Corporation.',
            'default_og_media_id' => 25,
            'robots_txt_custom_rules' => "User-agent: *\nDisallow: /admin",
        ])->assertRedirect(route('admin.settings.index', ['group' => 'seo']));

        $seo = app(SeoDefaultSettings::class);
        $this->assertSame('| Acme Corp', $seo->default_meta_title_suffix);
        $this->assertSame('Official website of Acme Corporation.', $seo->default_meta_description);
        $this->assertSame(25, $seo->default_og_media_id);
        $this->assertSame("User-agent: *\nDisallow: /admin", $seo->robots_txt_custom_rules);

        // Activity logs recorded for all 4 groups
        $logs = Activity::query()
            ->where('log_name', 'settings')
            ->where('causer_id', $admin->id)
            ->get();

        $this->assertCount(4, $logs);
        $this->assertEqualsCanonicalizing(
            ['general', 'company', 'social', 'seo'],
            $logs->pluck('properties.group')->all()
        );
    }

    public function test_social_settings_rejects_invalid_or_javascript_urls(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');

        $this->actingAs($admin);

        $response = $this->put(route('admin.settings.update', ['group' => 'social']), [
            'instagram_url' => 'javascript:alert(1)',
            'linkedin_url' => 'not-a-valid-url',
            'facebook_url' => 'ftp://example.com/file',
            'youtube_url' => 'https://youtube.com/@valid',
            'x_url' => '',
            'tiktok_url' => null,
        ]);

        $response->assertSessionHasErrors([
            'instagram_url',
            'linkedin_url',
            'facebook_url',
        ]);
        $response->assertSessionDoesntHaveErrors([
            'youtube_url',
            'x_url',
            'tiktok_url',
        ]);
    }

    public function test_editor_gets_403_on_settings_and_activity_logs(): void
    {
        $editor = User::factory()->create(['is_active' => true]);
        $editor->assignRole('Editor');

        $this->actingAs($editor);

        $this->get(route('admin.settings.index'))->assertForbidden();
        $this->get(route('admin.settings.index', ['group' => 'general']))->assertForbidden();
        $this->put(route('admin.settings.update', ['group' => 'general']), [
            'site_name' => 'Hacked',
            'default_locale' => 'en',
            'timezone' => 'UTC',
        ])->assertForbidden();

        $this->get(route('admin.activity-logs.index'))->assertForbidden();
    }

    public function test_only_super_admin_can_view_activity_logs(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Admin');

        $superAdmin = User::factory()->create(['is_active' => true]);
        $superAdmin->assignRole('Super Admin');

        activity('settings')
            ->causedBy($admin)
            ->withProperties(['group' => 'general'])
            ->log('updated');

        $this->actingAs($admin)
            ->get(route('admin.activity-logs.index'))
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->get(route('admin.activity-logs.index'))
            ->assertOk()
            ->assertSee('settings')
            ->assertSee('updated')
            ->assertSee($admin->name);
    }
}
