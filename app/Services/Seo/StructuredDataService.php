<?php

namespace App\Services\Seo;

use App\Models\Page;
use App\Models\Post;
use App\Settings\CompanySettings;
use App\Settings\GeneralSettings;
use App\Settings\SocialSettings;
use Spatie\SchemaOrg\Schema;

class StructuredDataService
{
    public function __construct(
        private readonly GeneralSettings $generalSettings,
        private readonly CompanySettings $companySettings,
        private readonly SocialSettings $socialSettings,
    ) {}

    /**
     * @return list<string>
     */
    public function forPage(Page $page): array
    {
        $scripts = [];
        $siteName = $this->generalSettings->site_name ?: (string) config('app.name', 'Company Profile');
        $baseUrl = url('/');

        if ($page->is_homepage) {
            $organization = Schema::organization()
                ->name($this->companySettings->company_legal_name ?: $siteName)
                ->url($baseUrl);

            if ($this->companySettings->company_email) {
                $organization->email($this->companySettings->company_email);
            }

            if ($this->companySettings->company_phone) {
                $organization->telephone($this->companySettings->company_phone);
            }

            $sameAs = array_values(array_filter([
                $this->socialSettings->instagram_url,
                $this->socialSettings->linkedin_url,
                $this->socialSettings->facebook_url,
                $this->socialSettings->youtube_url,
                $this->socialSettings->x_url,
                $this->socialSettings->tiktok_url,
            ]));

            if ($sameAs !== []) {
                $organization->sameAs($sameAs);
            }

            $website = Schema::webSite()
                ->name($siteName)
                ->url($baseUrl);

            $scripts[] = $organization->toScript();
            $scripts[] = $website->toScript();
        } else {
            $pageUrl = route('public.pages.show', ['slug' => $page->slug]);

            $webPage = Schema::webPage()
                ->name($page->title)
                ->url($pageUrl);

            $scripts[] = $webPage->toScript();

            $breadcrumbItems = [
                Schema::listItem()->position(1)->name('Home')->item(Schema::webPage()->identifier($baseUrl)->url($baseUrl)),
            ];
            $position = 2;

            if ($page->relationLoaded('parent') && $page->parent !== null) {
                $parentUrl = $page->parent->is_homepage
                    ? $baseUrl
                    : route('public.pages.show', ['slug' => $page->parent->slug]);

                $breadcrumbItems[] = Schema::listItem()
                    ->position($position)
                    ->name($page->parent->title)
                    ->item(Schema::webPage()->identifier($parentUrl)->url($parentUrl));
                $position++;
            }

            $breadcrumbItems[] = Schema::listItem()
                ->position($position)
                ->name($page->title)
                ->item(Schema::webPage()->identifier($pageUrl)->url($pageUrl));

            $scripts[] = Schema::breadcrumbList()
                ->itemListElement($breadcrumbItems)
                ->toScript();
        }

        if ($page->relationLoaded('activeSections')) {
            $faqQuestions = [];

            foreach ($page->activeSections as $section) {
                if ($section->type !== 'faq') {
                    continue;
                }

                $content = $section->content;
                $enableSchema = $content['enable_faq_schema'] ?? true;
                if (! $enableSchema) {
                    continue;
                }

                $items = $content['items'] ?? [];
                if (! is_array($items)) {
                    continue;
                }

                foreach ($items as $item) {
                    if (! is_array($item) || empty($item['question'])) {
                        continue;
                    }

                    $answerText = trim(strip_tags((string) ($item['answer_html'] ?? '')));
                    $faqQuestions[] = Schema::question()
                        ->name((string) $item['question'])
                        ->acceptedAnswer(Schema::answer()->text($answerText));
                }
            }

            if ($faqQuestions !== []) {
                $scripts[] = Schema::fAQPage()
                    ->mainEntity($faqQuestions)
                    ->toScript();
            }
        }

        return $scripts;
    }

    /**
     * @return list<string>
     */
    public function forPost(Post $post): array
    {
        $siteName = $this->generalSettings->site_name ?: (string) config('app.name', 'Company Profile');
        $baseUrl = url('/');
        $postUrl = route('public.blog.show', ['post' => $post->slug]);

        $article = Schema::article()
            ->headline($post->title)
            ->url($postUrl)
            ->publisher(Schema::organization()->name($siteName)->url($baseUrl));

        if ($post->excerpt) {
            $article->description($post->excerpt);
        }

        if ($post->relationLoaded('author') && $post->author !== null) {
            $article->author(Schema::person()->name($post->author->name));
        }

        if ($post->published_at !== null) {
            $article->datePublished($post->published_at);
        }

        if ($post->updated_at !== null) {
            $article->dateModified($post->updated_at);
        }

        if ($post->relationLoaded('featuredMedia') && $post->featuredMedia !== null) {
            $imageUrl = $post->featuredMedia->url('og');
            if ($imageUrl !== '') {
                $article->image($imageUrl);
            }
        }

        $blogIndexUrl = route('public.blog.index');
        $breadcrumbs = [
            Schema::listItem()->position(1)->name('Home')->item(Schema::webPage()->identifier($baseUrl)->url($baseUrl)),
            Schema::listItem()->position(2)->name('Blog')->item(Schema::webPage()->identifier($blogIndexUrl)->url($blogIndexUrl)),
        ];
        $position = 3;

        if ($post->relationLoaded('category') && $post->category !== null) {
            $categoryUrl = route('public.blog.category', ['category' => $post->category->slug]);
            $breadcrumbs[] = Schema::listItem()
                ->position($position)
                ->name($post->category->name)
                ->item(Schema::webPage()->identifier($categoryUrl)->url($categoryUrl));
            $position++;
        }

        $breadcrumbs[] = Schema::listItem()
            ->position($position)
            ->name($post->title)
            ->item(Schema::webPage()->identifier($postUrl)->url($postUrl));

        return [
            $article->toScript(),
            Schema::breadcrumbList()->itemListElement($breadcrumbs)->toScript(),
        ];
    }
}
