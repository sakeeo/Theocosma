<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class GeneralSettings extends Settings
{
    public string $site_name;

    public ?string $site_tagline;

    public ?int $logo_media_id;

    public ?int $logo_dark_media_id;

    public ?int $favicon_media_id;

    public string $default_locale;

    public string $timezone;

    public static function group(): string
    {
        return 'general';
    }
}
