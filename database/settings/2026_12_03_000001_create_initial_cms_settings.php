<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // General settings
        $this->migrator->add('general.site_name', 'Theocosma');
        $this->migrator->add('general.site_tagline', 'Yoursite under control');
        $this->migrator->add('general.logo_media_id', null);
        $this->migrator->add('general.logo_dark_media_id', null);
        $this->migrator->add('general.favicon_media_id', null);
        $this->migrator->add('general.default_locale', 'en');
        $this->migrator->add('general.timezone', 'UTC');

        // Company settings
        $this->migrator->add('company.company_legal_name', null);
        $this->migrator->add('company.company_email', null);
        $this->migrator->add('company.company_phone', null);
        $this->migrator->add('company.company_whatsapp', null);
        $this->migrator->add('company.company_address', null);
        $this->migrator->add('company.business_description', null);
        $this->migrator->add('company.operating_hours', null);

        // Social settings
        $this->migrator->add('social.instagram_url', null);
        $this->migrator->add('social.linkedin_url', null);
        $this->migrator->add('social.facebook_url', null);
        $this->migrator->add('social.youtube_url', null);
        $this->migrator->add('social.x_url', null);
        $this->migrator->add('social.tiktok_url', null);

        // SEO Default settings
        $this->migrator->add('seo.default_meta_title_suffix', null);
        $this->migrator->add('seo.default_meta_description', null);
        $this->migrator->add('seo.default_og_media_id', null);
        $this->migrator->add('seo.robots_txt_custom_rules', null);
    }

    public function down(): void
    {
        // General settings
        $this->migrator->deleteIfExists('general.site_name');
        $this->migrator->deleteIfExists('general.site_tagline');
        $this->migrator->deleteIfExists('general.logo_media_id');
        $this->migrator->deleteIfExists('general.logo_dark_media_id');
        $this->migrator->deleteIfExists('general.favicon_media_id');
        $this->migrator->deleteIfExists('general.default_locale');
        $this->migrator->deleteIfExists('general.timezone');

        // Company settings
        $this->migrator->deleteIfExists('company.company_legal_name');
        $this->migrator->deleteIfExists('company.company_email');
        $this->migrator->deleteIfExists('company.company_phone');
        $this->migrator->deleteIfExists('company.company_whatsapp');
        $this->migrator->deleteIfExists('company.company_address');
        $this->migrator->deleteIfExists('company.business_description');
        $this->migrator->deleteIfExists('company.operating_hours');

        // Social settings
        $this->migrator->deleteIfExists('social.instagram_url');
        $this->migrator->deleteIfExists('social.linkedin_url');
        $this->migrator->deleteIfExists('social.facebook_url');
        $this->migrator->deleteIfExists('social.youtube_url');
        $this->migrator->deleteIfExists('social.x_url');
        $this->migrator->deleteIfExists('social.tiktok_url');

        // SEO Default settings
        $this->migrator->deleteIfExists('seo.default_meta_title_suffix');
        $this->migrator->deleteIfExists('seo.default_meta_description');
        $this->migrator->deleteIfExists('seo.default_og_media_id');
        $this->migrator->deleteIfExists('seo.robots_txt_custom_rules');
    }
};
