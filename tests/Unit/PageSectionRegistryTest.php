<?php

namespace Tests\Unit;

use App\Support\PageSectionRegistry;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class PageSectionRegistryTest extends TestCase
{
    public function test_registers_exact_11_canonical_section_types(): void
    {
        $registry = app(PageSectionRegistry::class);
        $types = array_keys($registry->all());

        $this->assertSame([
            'hero',
            'about',
            'services',
            'features',
            'statistics',
            'testimonials',
            'clients_partners',
            'gallery',
            'faq',
            'cta',
            'contact',
        ], $types);
    }

    public function test_returns_null_for_unregistered_or_traversal_section_type(): void
    {
        $registry = app(PageSectionRegistry::class);

        $this->assertFalse($registry->isRegistered('../../etc/passwd'));
        $this->assertFalse($registry->isRegistered('unknown'));
        $this->assertNull($registry->resolvePublicView('../../etc/passwd'));
        $this->assertNull($registry->resolvePublicView('unknown'));
        $this->assertNull($registry->resolveAdminPartial('../../etc/passwd'));
        $this->assertNotNull($registry->resolvePublicView('hero'));
        $this->assertNotNull($registry->resolveAdminPartial('clients_partners'));
    }

    public function test_validates_required_fields_for_each_of_the_11_section_types(): void
    {
        $registry = app(PageSectionRegistry::class);

        foreach (array_keys($registry->all()) as $type) {
            $rules = $registry->rulesFor($type, 'content');
            $this->assertNotEmpty($rules, "Expected validation rules for section type '{$type}'.");
        }

        // Hero requires headline
        $heroValidator = Validator::make(['content' => []], $registry->rulesFor('hero'));
        $this->assertTrue($heroValidator->fails());
        $this->assertArrayHasKey('content.headline', $heroValidator->errors()->toArray());

        // Contact rejects non-https map_embed_url
        $contactValidator = Validator::make([
            'content' => [
                'heading' => 'Contact Us',
                'map_embed_url' => 'javascript:alert(1)',
            ],
        ], $registry->rulesFor('contact'));
        $this->assertTrue($contactValidator->fails());
        $this->assertArrayHasKey('content.map_embed_url', $contactValidator->errors()->toArray());
    }

    public function test_sanitizes_html_in_about_and_faq_sections(): void
    {
        $registry = app(PageSectionRegistry::class);

        $aboutClean = $registry->sanitizeContent('about', [
            'heading' => 'About Us',
            'content_html' => '<p>Trusted partner</p><script>alert(1)</script><a href="https://example.com" target="_blank">More</a>',
        ]);

        $this->assertStringNotContainsString('<script', (string) $aboutClean['content_html']);
        $this->assertStringContainsString('<p>Trusted partner</p>', (string) $aboutClean['content_html']);
        $this->assertStringContainsString('noopener', (string) $aboutClean['content_html']);

        $faqClean = $registry->sanitizeContent('faq', [
            'heading' => 'FAQ',
            'items' => [
                [
                    'question' => 'How does it work?',
                    'answer_html' => '<p>Simple</p><img src=x onerror=alert(1)>',
                ],
            ],
        ]);

        $this->assertStringNotContainsString('onerror', (string) $faqClean['items'][0]['answer_html']);
        $this->assertStringContainsString('<p>Simple</p>', (string) $faqClean['items'][0]['answer_html']);
    }

    public function test_extracts_nested_media_asset_ids_from_hero_services_testimonials_clients_and_gallery(): void
    {
        $registry = app(PageSectionRegistry::class);

        $this->assertSame(
            ['background_media_id' => 11],
            $registry->extractMediaUsages('hero', ['background_media_id' => 11])
        );

        $this->assertSame(
            ['media_id' => 12],
            $registry->extractMediaUsages('about', ['media_id' => 12])
        );

        $this->assertSame(
            ['items.0.media_id' => 21, 'items.1.media_id' => 22],
            $registry->extractMediaUsages('services', [
                'items' => [
                    ['title' => 'A', 'media_id' => 21],
                    ['title' => 'B', 'media_id' => 22],
                ],
            ])
        );

        $this->assertSame(
            ['items.0.avatar_media_id' => 31],
            $registry->extractMediaUsages('testimonials', [
                'items' => [
                    ['name' => 'Jane', 'quote' => 'Great!', 'avatar_media_id' => 31],
                ],
            ])
        );

        $this->assertSame(
            ['items.0.logo_media_id' => 41],
            $registry->extractMediaUsages('clients_partners', [
                'items' => [
                    ['name' => 'Acme', 'logo_media_id' => 41],
                ],
            ])
        );

        $this->assertSame(
            ['items.0.media_id' => 51],
            $registry->extractMediaUsages('gallery', [
                'items' => [
                    ['media_id' => 51, 'caption' => 'Office'],
                ],
            ])
        );
    }
}
