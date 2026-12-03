<?php

namespace App\Support;

use App\Services\Content\HtmlSanitizerService;

class PageSectionRegistry
{
    public function __construct(
        private readonly HtmlSanitizerService $htmlSanitizer,
    ) {}

    /**
     * @return array<string, array{
     *     label: string,
     *     description: string,
     *     icon: string,
     *     public_view: string,
     *     admin_partial: string,
     *     defaults: array<string, mixed>
     * }>
     */
    public function all(): array
    {
        return [
            'hero' => [
                'label' => 'Hero Banner',
                'description' => 'Primary headline, subheadline, CTAs, and background visual.',
                'icon' => 'sparkles',
                'public_view' => 'components.sections.hero',
                'admin_partial' => 'admin.pages.sections.hero',
                'defaults' => [
                    'badge' => '',
                    'headline' => '',
                    'subheadline' => '',
                    'primary_cta_label' => '',
                    'primary_cta_url' => '',
                    'secondary_cta_label' => '',
                    'secondary_cta_url' => '',
                    'background_media_id' => null,
                    'background_image_url' => '',
                ],
            ],
            'about' => [
                'label' => 'About / Story',
                'description' => 'Company story with rich text and optional side image.',
                'icon' => 'building-2',
                'public_view' => 'components.sections.about',
                'admin_partial' => 'admin.pages.sections.about',
                'defaults' => [
                    'eyebrow' => '',
                    'heading' => '',
                    'content_html' => '',
                    'media_id' => null,
                    'media_position' => 'right',
                ],
            ],
            'services' => [
                'label' => 'Services Grid',
                'description' => 'List of core company services with optional images and links.',
                'icon' => 'briefcase',
                'public_view' => 'components.sections.services',
                'admin_partial' => 'admin.pages.sections.services',
                'defaults' => [
                    'heading' => '',
                    'subheading' => '',
                    'items' => [],
                ],
            ],
            'features' => [
                'label' => 'Features / Why Us',
                'description' => 'Key differentiators and value propositions.',
                'icon' => 'check-circle-2',
                'public_view' => 'components.sections.features',
                'admin_partial' => 'admin.pages.sections.features',
                'defaults' => [
                    'heading' => '',
                    'subheading' => '',
                    'items' => [],
                ],
            ],
            'statistics' => [
                'label' => 'Statistics / Metrics',
                'description' => 'Highlight key company numbers and milestones.',
                'icon' => 'bar-chart-3',
                'public_view' => 'components.sections.statistics',
                'admin_partial' => 'admin.pages.sections.statistics',
                'defaults' => [
                    'heading' => '',
                    'items' => [],
                ],
            ],
            'testimonials' => [
                'label' => 'Testimonials',
                'description' => 'Client quotes with name, role, and avatar.',
                'icon' => 'message-square-quote',
                'public_view' => 'components.sections.testimonials',
                'admin_partial' => 'admin.pages.sections.testimonials',
                'defaults' => [
                    'heading' => '',
                    'items' => [],
                ],
            ],
            'clients_partners' => [
                'label' => 'Clients & Partners',
                'description' => 'Logo wall of clients and strategic partners.',
                'icon' => 'handshake',
                'public_view' => 'components.sections.clients-partners',
                'admin_partial' => 'admin.pages.sections.clients-partners',
                'defaults' => [
                    'heading' => '',
                    'items' => [],
                ],
            ],
            'gallery' => [
                'label' => 'Image Gallery',
                'description' => 'Grid of curated company or project images.',
                'icon' => 'images',
                'public_view' => 'components.sections.gallery',
                'admin_partial' => 'admin.pages.sections.gallery',
                'defaults' => [
                    'heading' => '',
                    'items' => [],
                ],
            ],
            'faq' => [
                'label' => 'FAQ Accordion',
                'description' => 'Frequently asked questions with rich text answers.',
                'icon' => 'help-circle',
                'public_view' => 'components.sections.faq',
                'admin_partial' => 'admin.pages.sections.faq',
                'defaults' => [
                    'heading' => '',
                    'items' => [],
                ],
            ],
            'cta' => [
                'label' => 'Call to Action',
                'description' => 'Focused conversion banner with button.',
                'icon' => 'megaphone',
                'public_view' => 'components.sections.cta',
                'admin_partial' => 'admin.pages.sections.cta',
                'defaults' => [
                    'heading' => '',
                    'description' => '',
                    'button_label' => '',
                    'button_url' => '',
                ],
            ],
            'contact' => [
                'label' => 'Contact Section',
                'description' => 'Contact details, map embed, and inquiry form toggle.',
                'icon' => 'mail',
                'public_view' => 'components.sections.contact',
                'admin_partial' => 'admin.pages.sections.contact',
                'defaults' => [
                    'heading' => '',
                    'subheading' => '',
                    'show_form' => true,
                    'map_embed_url' => '',
                ],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public function types(): array
    {
        return array_keys($this->all());
    }

    public function isRegistered(string $type): bool
    {
        return array_key_exists($type, $this->all());
    }

    public function resolvePublicView(string $type): ?string
    {
        return $this->all()[$type]['public_view'] ?? null;
    }

    public function resolveAdminPartial(string $type): ?string
    {
        return $this->all()[$type]['admin_partial'] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultsFor(string $type): array
    {
        return $this->all()[$type]['defaults'] ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    public function rulesFor(string $type, string $prefix = 'content'): array
    {
        return match ($type) {
            'hero' => [
                "{$prefix}.badge" => ['nullable', 'string', 'max:100'],
                "{$prefix}.headline" => ['required', 'string', 'max:255'],
                "{$prefix}.subheadline" => ['nullable', 'string', 'max:1000'],
                "{$prefix}.primary_cta_label" => ['nullable', 'string', 'max:100'],
                "{$prefix}.primary_cta_url" => ['nullable', 'string', 'max:500'],
                "{$prefix}.secondary_cta_label" => ['nullable', 'string', 'max:100'],
                "{$prefix}.secondary_cta_url" => ['nullable', 'string', 'max:500'],
                "{$prefix}.background_media_id" => ['nullable', 'integer', 'exists:media_assets,id'],
                "{$prefix}.background_image_url" => ['nullable', 'url:http,https', 'max:1000'],
            ],
            'about' => [
                "{$prefix}.eyebrow" => ['nullable', 'string', 'max:100'],
                "{$prefix}.heading" => ['required', 'string', 'max:255'],
                "{$prefix}.content_html" => ['nullable', 'string'],
                "{$prefix}.media_id" => ['nullable', 'integer', 'exists:media_assets,id'],
                "{$prefix}.media_position" => ['nullable', 'in:left,right'],
            ],
            'services' => [
                "{$prefix}.heading" => ['required', 'string', 'max:255'],
                "{$prefix}.subheading" => ['nullable', 'string', 'max:1000'],
                "{$prefix}.items" => ['nullable', 'array'],
                "{$prefix}.items.*.title" => ['required', 'string', 'max:255'],
                "{$prefix}.items.*.description" => ['nullable', 'string', 'max:1000'],
                "{$prefix}.items.*.icon" => ['nullable', 'string', 'max:100'],
                "{$prefix}.items.*.media_id" => ['nullable', 'integer', 'exists:media_assets,id'],
                "{$prefix}.items.*.url" => ['nullable', 'string', 'max:500'],
            ],
            'features' => [
                "{$prefix}.heading" => ['required', 'string', 'max:255'],
                "{$prefix}.subheading" => ['nullable', 'string', 'max:1000'],
                "{$prefix}.items" => ['nullable', 'array'],
                "{$prefix}.items.*.title" => ['required', 'string', 'max:255'],
                "{$prefix}.items.*.description" => ['nullable', 'string', 'max:1000'],
                "{$prefix}.items.*.icon" => ['nullable', 'string', 'max:100'],
            ],
            'statistics' => [
                "{$prefix}.heading" => ['nullable', 'string', 'max:255'],
                "{$prefix}.items" => ['required', 'array', 'min:1'],
                "{$prefix}.items.*.value" => ['required', 'string', 'max:64'],
                "{$prefix}.items.*.label" => ['required', 'string', 'max:120'],
                "{$prefix}.items.*.suffix" => ['nullable', 'string', 'max:32'],
            ],
            'testimonials' => [
                "{$prefix}.heading" => ['required', 'string', 'max:255'],
                "{$prefix}.items" => ['nullable', 'array'],
                "{$prefix}.items.*.name" => ['required', 'string', 'max:150'],
                "{$prefix}.items.*.role" => ['nullable', 'string', 'max:150'],
                "{$prefix}.items.*.company" => ['nullable', 'string', 'max:150'],
                "{$prefix}.items.*.quote" => ['required', 'string', 'max:2000'],
                "{$prefix}.items.*.avatar_media_id" => ['nullable', 'integer', 'exists:media_assets,id'],
            ],
            'clients_partners' => [
                "{$prefix}.heading" => ['nullable', 'string', 'max:255'],
                "{$prefix}.items" => ['nullable', 'array'],
                "{$prefix}.items.*.name" => ['required', 'string', 'max:150'],
                "{$prefix}.items.*.logo_media_id" => ['nullable', 'integer', 'exists:media_assets,id'],
                "{$prefix}.items.*.url" => ['nullable', 'url:http,https', 'max:500'],
            ],
            'gallery' => [
                "{$prefix}.heading" => ['nullable', 'string', 'max:255'],
                "{$prefix}.items" => ['nullable', 'array'],
                "{$prefix}.items.*.media_id" => ['required', 'integer', 'exists:media_assets,id'],
                "{$prefix}.items.*.caption" => ['nullable', 'string', 'max:255'],
            ],
            'faq' => [
                "{$prefix}.heading" => ['required', 'string', 'max:255'],
                "{$prefix}.items" => ['nullable', 'array'],
                "{$prefix}.items.*.question" => ['required', 'string', 'max:255'],
                "{$prefix}.items.*.answer_html" => ['required', 'string'],
            ],
            'cta' => [
                "{$prefix}.heading" => ['required', 'string', 'max:255'],
                "{$prefix}.description" => ['nullable', 'string', 'max:1000'],
                "{$prefix}.button_label" => ['required', 'string', 'max:100'],
                "{$prefix}.button_url" => ['required', 'string', 'max:500'],
            ],
            'contact' => [
                "{$prefix}.heading" => ['required', 'string', 'max:255'],
                "{$prefix}.subheading" => ['nullable', 'string', 'max:1000'],
                "{$prefix}.show_form" => ['nullable', 'boolean'],
                "{$prefix}.map_embed_url" => ['nullable', 'url:https', 'max:1000'],
            ],
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public function sanitizeContent(string $type, array $content): array
    {
        if ($type === 'about' && isset($content['content_html'])) {
            $content['content_html'] = $this->htmlSanitizer->clean((string) $content['content_html']);
        }

        if ($type === 'faq' && isset($content['items']) && is_array($content['items'])) {
            foreach ($content['items'] as $index => $item) {
                if (is_array($item) && isset($item['answer_html'])) {
                    $content['items'][$index]['answer_html'] = $this->htmlSanitizer->clean((string) $item['answer_html']);
                }
            }
        }

        return $content;
    }

    /**
     * Extract all media_asset_id references from a section's JSON content.
     *
     * @param  array<string, mixed>  $content
     * @return array<string, int>
     */
    public function extractMediaUsages(string $type, array $content): array
    {
        $usages = [];

        if ($type === 'hero' && $this->isPositiveInt($content['background_media_id'] ?? null)) {
            $usages['background_media_id'] = (int) $content['background_media_id'];
        }

        if ($type === 'about' && $this->isPositiveInt($content['media_id'] ?? null)) {
            $usages['media_id'] = (int) $content['media_id'];
        }

        $items = $content['items'] ?? null;
        if (is_array($items)) {
            foreach (array_values($items) as $index => $item) {
                if (! is_array($item)) {
                    continue;
                }

                foreach (['media_id', 'avatar_media_id', 'logo_media_id'] as $key) {
                    if ($this->isPositiveInt($item[$key] ?? null)) {
                        $usages["items.{$index}.{$key}"] = (int) $item[$key];
                    }
                }
            }
        }

        return $usages;
    }

    private function isPositiveInt(mixed $value): bool
    {
        return is_numeric($value) && (int) $value > 0;
    }
}
