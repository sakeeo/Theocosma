<?php

namespace App\Services\Pages;

use App\Enums\ContentStatus;
use App\Jobs\GenerateSitemapJob;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\User;
use App\Services\Media\MediaUsageService;
use App\Services\Navigation\MenuCacheService;
use App\Services\Seo\SitemapGeneratorService;
use App\Support\PageSectionRegistry;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class PageEditorService
{
    public function __construct(
        private readonly PageSectionRegistry $registry,
        private readonly MediaUsageService $mediaUsageService,
        private readonly MenuCacheService $menuCacheService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function save(array $data, User $actor, ?Page $page = null): Page
    {
        $statusValue = (string) ($data['status'] ?? ContentStatus::Draft->value);
        $status = ContentStatus::from($statusValue);

        if ($status === ContentStatus::Published && ! $actor->can('pages.publish')) {
            throw new AuthorizationException('You do not have permission to publish pages.');
        }

        $isHomepage = (bool) ($data['is_homepage'] ?? false);
        if ($isHomepage && $status !== ContentStatus::Published) {
            throw ValidationException::withMessages([
                'is_homepage' => 'Only a published page can be set as the Homepage.',
            ]);
        }

        $parentId = isset($data['parent_id']) && $data['parent_id'] !== ''
            ? (int) $data['parent_id']
            : null;

        $publishedAt = $data['published_at'] ?? null;
        if ($status === ContentStatus::Published && empty($publishedAt)) {
            $publishedAt = ($page !== null && $page->published_at !== null) ? $page->published_at : now();
        }

        return DB::transaction(function () use ($data, $actor, $page, $status, $isHomepage, $parentId, $publishedAt): Page {
            $isNew = $page === null;
            $model = $page ?? new Page;

            if ($isHomepage) {
                Page::query()
                    ->where('is_homepage', true)
                    ->when(! $isNew, fn ($q) => $q->where('id', '!=', $model->id))
                    ->update(['is_homepage' => false]);
            }

            $model->fill([
                'parent_id' => $parentId,
                'title' => (string) $data['title'],
                'template' => (string) ($data['template'] ?? 'default'),
                'status' => $status,
                'is_homepage' => $isHomepage,
                'published_at' => $publishedAt,
                'updated_by' => $actor->id,
            ]);

            if ($isNew) {
                $model->created_by = $actor->id;
            }

            if (isset($data['slug']) && trim((string) $data['slug']) !== '') {
                $model->slug = trim((string) $data['slug']);
            }

            $model->save();

            if (array_key_exists('sections', $data) && is_array($data['sections'])) {
                $this->syncSections($model, $data['sections']);
            }

            if (array_key_exists('seo', $data) && is_array($data['seo'])) {
                $this->syncSeo($model, $data['seo']);
            }

            activity('pages')
                ->causedBy($actor)
                ->performedOn($model)
                ->withProperties([
                    'status' => $status->value,
                    'is_homepage' => $isHomepage,
                ])
                ->log($isNew ? 'created' : 'updated');

            $this->menuCacheService->flush();
            app(SitemapGeneratorService::class)->forgetCache();
            GenerateSitemapJob::dispatch();

            return $model->fresh(['sections']) ?? $model;
        });
    }

    /**
     * @throws ValidationException
     */
    public function delete(Page $page, User $actor): void
    {
        if ($page->is_homepage) {
            throw ValidationException::withMessages([
                'page' => 'The active Homepage cannot be deleted. Assign another published page as Homepage first.',
            ]);
        }

        DB::transaction(function () use ($page, $actor): void {
            $sectionIds = $page->sections()->pluck('id');
            foreach ($sectionIds as $sectionId) {
                $this->mediaUsageService->clear(PageSection::class, (int) $sectionId);
            }
            $this->mediaUsageService->clear(Page::class, $page->id);

            $page->delete();

            activity('pages')
                ->causedBy($actor)
                ->performedOn($page)
                ->log('deleted');

            $this->menuCacheService->flush();
            app(SitemapGeneratorService::class)->forgetCache();
            GenerateSitemapJob::dispatch();
        });
    }

    /**
     * @return array{preview_url: string, expires_at: string}
     */
    public function generatePreviewUrl(Page $page, int $ttlMinutes = 60): array
    {
        $expiresAt = Carbon::now()->addMinutes($ttlMinutes);

        $url = URL::temporarySignedRoute(
            'public.pages.preview',
            $expiresAt,
            ['page' => $page->id]
        );

        return [
            'preview_url' => $url,
            'expires_at' => $expiresAt->toIso8601String(),
        ];
    }

    /**
     * @param  array<int|string, mixed>  $sectionsPayload
     */
    private function syncSections(Page $page, array $sectionsPayload): void
    {
        $existingSections = $page->sections()->get()->keyBy('id');
        $keptIds = [];
        $order = 1;

        foreach (array_values($sectionsPayload) as $rawSection) {
            if (! is_array($rawSection)) {
                continue;
            }

            $type = (string) ($rawSection['type'] ?? '');
            if (! $this->registry->isRegistered($type)) {
                continue;
            }

            $rawContent = is_array($rawSection['content'] ?? null) ? $rawSection['content'] : [];
            $cleanContent = $this->registry->sanitizeContent($type, $rawContent);
            $sectionId = isset($rawSection['id']) && is_numeric($rawSection['id']) ? (int) $rawSection['id'] : null;

            if ($sectionId !== null && $existingSections->has($sectionId)) {
                /** @var PageSection $section */
                $section = $existingSections->get($sectionId);
                $section->update([
                    'type' => $type,
                    'title' => isset($rawSection['title']) && trim((string) $rawSection['title']) !== '' ? trim((string) $rawSection['title']) : null,
                    'content' => $cleanContent,
                    'sort_order' => $order,
                    'is_active' => (bool) ($rawSection['is_active'] ?? true),
                ]);
            } else {
                $section = $page->sections()->create([
                    'type' => $type,
                    'title' => isset($rawSection['title']) && trim((string) $rawSection['title']) !== '' ? trim((string) $rawSection['title']) : null,
                    'content' => $cleanContent,
                    'sort_order' => $order,
                    'is_active' => (bool) ($rawSection['is_active'] ?? true),
                ]);
            }

            $keptIds[] = $section->id;
            $usages = $this->registry->extractMediaUsages($type, $cleanContent);
            $this->mediaUsageService->sync(PageSection::class, $section->id, $usages);
            $order++;
        }

        // Remove deleted sections and their media usages
        foreach ($existingSections as $existingId => $existingSection) {
            if (! in_array($existingId, $keptIds, true)) {
                $this->mediaUsageService->clear(PageSection::class, (int) $existingId);
                $existingSection->delete();
            }
        }
    }

    /**
     * @param  array<string, mixed>  $seoData
     */
    private function syncSeo(Page $page, array $seoData): void
    {
        $ogMediaId = isset($seoData['og_media_id']) && $seoData['og_media_id'] !== '' && is_numeric($seoData['og_media_id'])
            ? (int) $seoData['og_media_id']
            : null;

        $ogImageUrl = null;
        if ($ogMediaId !== null) {
            $asset = MediaAsset::query()->with('media')->find($ogMediaId);
            $ogImageUrl = $asset?->url('og') ?: null;
        }

        $page->seo()->updateOrCreate(
            [],
            [
                'title' => isset($seoData['title']) && trim((string) $seoData['title']) !== '' ? trim((string) $seoData['title']) : null,
                'description' => isset($seoData['description']) && trim((string) $seoData['description']) !== '' ? trim((string) $seoData['description']) : null,
                'canonical_url' => isset($seoData['canonical_url']) && trim((string) $seoData['canonical_url']) !== '' ? trim((string) $seoData['canonical_url']) : null,
                'robots' => isset($seoData['robots']) && trim((string) $seoData['robots']) !== '' ? trim((string) $seoData['robots']) : null,
                'og_media_id' => $ogMediaId,
                'image' => $ogImageUrl,
            ]
        );

        $this->mediaUsageService->sync(Page::class, $page->id, [
            'seo_og_media_id' => $ogMediaId,
        ]);
    }
}
