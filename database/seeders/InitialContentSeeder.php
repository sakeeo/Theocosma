<?php

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Enums\MenuTarget;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use App\Services\Navigation\MenuCacheService;
use App\Services\Seo\SitemapGeneratorService;
use App\Settings\CompanySettings;
use App\Settings\GeneralSettings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class InitialContentSeeder extends Seeder
{
    public function run(): void
    {
        $adminEmail = (string) env('CMS_ADMIN_EMAIL', 'admin@company.test');
        $adminName = (string) env('CMS_ADMIN_NAME', 'Super Admin');
        $adminPassword = (string) env('CMS_ADMIN_PASSWORD', 'password');

        $superAdmin = User::query()->firstOrCreate(
            ['email' => $adminEmail],
            [
                'name' => $adminName,
                'password' => Hash::make($adminPassword),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        if (! $superAdmin->hasRole('Super Admin')) {
            $superAdmin->assignRole('Super Admin');
        }

        $generalSettings = app(GeneralSettings::class);
        if ($generalSettings->site_name === '' || $generalSettings->site_name === 'Company Profile CMS') {
            $generalSettings->site_name = 'Theocosma';
            $generalSettings->site_tagline = 'Yoursite under control';
            $generalSettings->save();
        }

        $companySettings = app(CompanySettings::class);
        if (empty($companySettings->company_email)) {
            $companySettings->company_legal_name = 'Theocosma';
            $companySettings->company_email = 'hello@theocosma.com';
            $companySettings->company_phone = '+62 21 5550 1234';
            $companySettings->company_address = 'Jl. Sudirman No. 10, Jakarta, Indonesia';
            $companySettings->operating_hours = 'Mon–Fri, 09:00–17:00 WIB';
            $companySettings->save();
        }

        // Homepage
        $homePage = Page::query()->firstOrCreate(
            ['slug' => 'home'],
            [
                'title' => 'Home',
                'template' => 'home',
                'status' => ContentStatus::Published,
                'is_homepage' => true,
                'published_at' => now(),
                'created_by' => $superAdmin->id,
                'updated_by' => $superAdmin->id,
            ]
        );

        if ($homePage->sections()->count() === 0) {
            $sections = [
                [
                    'type' => 'hero',
                    'title' => 'Hero Banner',
                    'sort_order' => 1,
                    'content' => [
                        'badge' => 'Trusted Enterprise Partner',
                        'headline' => 'Build Digital Products That Scale With Your Business',
                        'subheadline' => 'We design and engineer fast, secure, and maintainable web platforms tailored to your organization.',
                        'primary_cta_label' => 'Explore Services',
                        'primary_cta_url' => '#services',
                        'secondary_cta_label' => 'Contact Us',
                        'secondary_cta_url' => '#contact',
                        'background_image_url' => 'https://images.pexels.com/photos/7845342/pexels-photo-7845342.jpeg',
                    ],
                ],
                [
                    'type' => 'about',
                    'title' => 'About Us',
                    'sort_order' => 2,
                    'content' => [
                        'eyebrow' => 'Who We Are',
                        'heading' => 'Focused on clarity, craft, and measurable outcomes',
                        'content_html' => '<p>Our multidisciplinary team combines product strategy, clean software architecture, and editorial design to help modern companies communicate clearly and grow sustainably.</p>',
                        'media_position' => 'right',
                    ],
                ],
                [
                    'type' => 'services',
                    'title' => 'Our Services',
                    'sort_order' => 3,
                    'content' => [
                        'heading' => 'Core Capabilities',
                        'subheading' => 'End-to-end delivery from discovery to production operations.',
                        'items' => [
                            ['title' => 'Web Platform Engineering', 'description' => 'Custom Laravel applications built for reliability and speed.'],
                            ['title' => 'Product Design & UX', 'description' => 'Accessible, conversion-focused interfaces for web and mobile.'],
                            ['title' => 'Cloud & DevOps', 'description' => 'Automated deployments, monitoring, and backup strategies.'],
                        ],
                    ],
                ],
                [
                    'type' => 'statistics',
                    'title' => 'Company Metrics',
                    'sort_order' => 4,
                    'content' => [
                        'heading' => 'Proven Track Record',
                        'items' => [
                            ['value' => '120', 'suffix' => '+', 'label' => 'Projects Delivered'],
                            ['value' => '99.9', 'suffix' => '%', 'label' => 'Uptime SLA'],
                            ['value' => '10', 'suffix' => ' yrs', 'label' => 'Industry Experience'],
                            ['value' => '45', 'suffix' => '+', 'label' => 'Enterprise Clients'],
                        ],
                    ],
                ],
                [
                    'type' => 'faq',
                    'title' => 'FAQ',
                    'sort_order' => 5,
                    'content' => [
                        'heading' => 'Frequently Asked Questions',
                        'enable_faq_schema' => true,
                        'items' => [
                            [
                                'question' => 'How quickly can we start a project?',
                                'answer_html' => '<p>Discovery workshops typically begin within 5 business days of agreement.</p>',
                            ],
                            [
                                'question' => 'Do you provide ongoing maintenance?',
                                'answer_html' => '<p>Yes, we offer SLA-backed support, security updates, and continuous improvements.</p>',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => 'cta',
                    'title' => 'Call to Action',
                    'sort_order' => 6,
                    'content' => [
                        'heading' => 'Ready to modernize your digital presence?',
                        'description' => 'Schedule a discovery call with our engineering and design leads.',
                        'button_label' => 'Start a Conversation',
                        'button_url' => '#contact',
                    ],
                ],
                [
                    'type' => 'contact',
                    'title' => 'Contact Section',
                    'sort_order' => 7,
                    'content' => [
                        'heading' => 'Get in Touch',
                        'subheading' => 'Send us a message and our team will reply within one business day.',
                        'show_form' => true,
                        'map_embed_url' => '',
                    ],
                ],
            ];

            foreach ($sections as $section) {
                $homePage->sections()->create([
                    'type' => $section['type'],
                    'title' => $section['title'],
                    'content' => $section['content'],
                    'sort_order' => $section['sort_order'],
                    'is_active' => true,
                ]);
            }
        }

        // About Page
        $aboutPage = Page::query()->firstOrCreate(
            ['slug' => 'about'],
            [
                'title' => 'About',
                'template' => 'about',
                'status' => ContentStatus::Published,
                'is_homepage' => false,
                'published_at' => now(),
                'created_by' => $superAdmin->id,
                'updated_by' => $superAdmin->id,
            ]
        );

        if ($aboutPage->sections()->count() === 0) {
            $aboutPage->sections()->create([
                'type' => 'about',
                'title' => 'Company Story',
                'sort_order' => 1,
                'is_active' => true,
                'content' => [
                    'eyebrow' => 'Our Story',
                    'heading' => 'About Our Company',
                    'content_html' => '<p>Founded to help organizations ship dependable software with calm, maintainable engineering practices.</p>',
                    'media_position' => 'right',
                ],
            ]);
        }

        // Navigation Menus
        $headerMenu = Menu::query()->firstOrCreate(
            ['location' => 'header'],
            ['name' => 'Header Navigation']
        );

        if ($headerMenu->items()->count() === 0) {
            $headerMenu->items()->createMany([
                [
                    'label' => 'Home',
                    'page_id' => $homePage->id,
                    'target' => MenuTarget::Self->value,
                    'sort_order' => 1,
                    'is_active' => true,
                ],
                [
                    'label' => 'About',
                    'page_id' => $aboutPage->id,
                    'target' => MenuTarget::Self->value,
                    'sort_order' => 2,
                    'is_active' => true,
                ],
                [
                    'label' => 'Blog',
                    'url' => '/blog',
                    'target' => MenuTarget::Self->value,
                    'sort_order' => 3,
                    'is_active' => true,
                ],
            ]);
        }

        $footerMenu = Menu::query()->firstOrCreate(
            ['location' => 'footer'],
            ['name' => 'Footer Navigation']
        );

        if ($footerMenu->items()->count() === 0) {
            $footerMenu->items()->createMany([
                [
                    'label' => 'Home',
                    'page_id' => $homePage->id,
                    'target' => MenuTarget::Self->value,
                    'sort_order' => 1,
                    'is_active' => true,
                ],
                [
                    'label' => 'About',
                    'page_id' => $aboutPage->id,
                    'target' => MenuTarget::Self->value,
                    'sort_order' => 2,
                    'is_active' => true,
                ],
                [
                    'label' => 'Blog',
                    'url' => '/blog',
                    'target' => MenuTarget::Self->value,
                    'sort_order' => 3,
                    'is_active' => true,
                ],
            ]);
        }

        // Blog Category & 2 Sample Posts
        $category = Category::query()->firstOrCreate(
            ['slug' => 'company-news'],
            [
                'name' => 'Company News',
                'description' => 'Announcements, milestones, and insights from our team.',
                'sort_order' => 1,
            ]
        );

        Post::query()->firstOrCreate(
            ['slug' => 'welcome-to-our-new-company-website'],
            [
                'category_id' => $category->id,
                'author_id' => $superAdmin->id,
                'title' => 'Welcome to Our New Company Website',
                'excerpt' => 'Introducing our refreshed digital home powered by a fast, SEO-ready content platform.',
                'content' => '<p>We are excited to launch our new company profile website designed for clarity, speed, and easy editorial management.</p>',
                'status' => ContentStatus::Published,
                'published_at' => now()->subDays(2),
            ]
        );

        Post::query()->firstOrCreate(
            ['slug' => 'how-we-approach-reliable-software-engineering'],
            [
                'category_id' => $category->id,
                'author_id' => $superAdmin->id,
                'title' => 'How We Approach Reliable Software Engineering',
                'excerpt' => 'A look at our testing, security, and performance practices for long-lived web applications.',
                'content' => '<p>Reliable software starts with clear boundaries, automated tests, strict static analysis, and zero-surprise deployments.</p>',
                'status' => ContentStatus::Published,
                'published_at' => now()->subDay(),
            ]
        );

        app(MenuCacheService::class)->flush();
        app(SitemapGeneratorService::class)->forgetCache();
    }
}
