<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class SeoDefaultSettings extends Settings
{
    public ?string $default_meta_title_suffix;

    public ?string $default_meta_description;

    public ?int $default_og_media_id;

    public ?string $robots_txt_custom_rules;

    public static function group(): string
    {
        return 'seo';
    }
}
