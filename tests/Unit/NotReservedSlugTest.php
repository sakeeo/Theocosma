<?php

namespace Tests\Unit;

use App\Rules\NotReservedSlug;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class NotReservedSlugTest extends TestCase
{
    public function test_rejects_all_19_reserved_slugs_case_insensitively(): void
    {
        $reserved = [
            'admin',
            'login',
            'logout',
            'register',
            'password',
            'forgot-password',
            'reset-password',
            'verify-email',
            'blog',
            'contact/submit',
            'preview',
            'sitemap.xml',
            'robots.txt',
            'storage',
            'build',
            'assets',
            'up',
            'api',
            'livewire',
        ];

        $this->assertCount(19, $reserved);

        foreach ($reserved as $slug) {
            $validator = Validator::make(['slug' => strtoupper($slug)], [
                'slug' => [new NotReservedSlug],
            ]);

            $this->assertTrue($validator->fails(), "Expected reserved slug '{$slug}' to fail validation.");
        }
    }

    public function test_allows_normal_page_slugs(): void
    {
        foreach (['about-us', 'our-services', 'company-profile', 'contact'] as $slug) {
            $validator = Validator::make(['slug' => $slug], [
                'slug' => [new NotReservedSlug],
            ]);

            $this->assertFalse($validator->fails(), "Expected normal slug '{$slug}' to pass validation.");
        }
    }
}
