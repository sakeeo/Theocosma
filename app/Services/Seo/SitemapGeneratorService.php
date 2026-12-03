<?php

namespace App\Services\Seo;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class SitemapGeneratorService
{
    public const string CACHE_KEY = 'cms.sitemap.xml';

    public const string STORAGE_PATH = 'sitemap.xml';

    public function generate(): string
    {
        $sitemap = Sitemap::create();

        $sitemap->add(
            Url::create(url('/'))
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY)
                ->setPriority(1.0)
        );

        $sitemap->add(
            Url::create(route('public.blog.index'))
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY)
                ->setPriority(0.8)
        );

        $pages = Page::query()
            ->published()
            ->with('seo')
            ->get();

        foreach ($pages as $page) {
            if ($this->isNoindex($page->getRelation('seo'))) {
                continue;
            }

            if ($page->is_homepage) {
                continue;
            }

            $url = Url::create(route('public.pages.show', ['slug' => $page->slug]))
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)
                ->setPriority(0.8);

            if ($page->updated_at !== null) {
                $url->setLastModificationDate($page->updated_at);
            }

            $sitemap->add($url);
        }

        $posts = Post::query()
            ->published()
            ->with('seo')
            ->get();

        foreach ($posts as $post) {
            if ($this->isNoindex($post->getRelation('seo'))) {
                continue;
            }

            $url = Url::create(route('public.blog.show', ['post' => $post->slug]))
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)
                ->setPriority(0.7);

            if ($post->updated_at !== null) {
                $url->setLastModificationDate($post->updated_at);
            }

            $sitemap->add($url);
        }

        $categories = Category::query()
            ->whereHas('posts', fn ($q) => $q->published())
            ->get(['id', 'slug', 'updated_at']);

        foreach ($categories as $category) {
            $url = Url::create(route('public.blog.category', ['category' => $category->slug]))
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)
                ->setPriority(0.6);

            if ($category->updated_at !== null) {
                $url->setLastModificationDate($category->updated_at);
            }

            $sitemap->add($url);
        }

        $xml = $sitemap->render();

        Storage::disk('public')->put(self::STORAGE_PATH, $xml);
        Cache::put(self::CACHE_KEY, $xml, now()->addHours(12));

        return $xml;
    }

    public function getXml(): string
    {
        $cached = Cache::get(self::CACHE_KEY);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        return $this->generate();
    }

    public function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function isNoindex(mixed $seo): bool
    {
        if (! is_object($seo) || empty($seo->robots)) {
            return false;
        }

        return str_contains(strtolower((string) $seo->robots), 'noindex');
    }
}
