<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class CompanySettings extends Settings
{
    public ?string $company_legal_name;

    public ?string $company_email;

    public ?string $company_phone;

    public ?string $company_whatsapp;

    public ?string $company_address;

    public ?string $business_description;

    public ?string $operating_hours;

    public static function group(): string
    {
        return 'company';
    }
}
