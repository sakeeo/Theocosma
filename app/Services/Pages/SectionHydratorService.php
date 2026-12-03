<?php

namespace App\Services\Pages;

use App\Models\MediaAsset;
use App\Models\PageSection;
use App\Support\PageSectionRegistry;
use Illuminate\Support\Collection;

class SectionHydratorService
{
    public function __construct(
        private readonly PageSectionRegistry $registry,
    ) {}

    /**
     * Batch eager-load all MediaAssets referenced across a collection of PageSections.
     *
     * @param  Collection<int, PageSection>  $sections
     * @return Collection<int, MediaAsset>
     */
    public function hydrate(Collection $sections): Collection
    {
        $mediaIds = [];

        foreach ($sections as $section) {
            $extracted = $this->registry->extractMediaUsages($section->type, $section->content);

            foreach ($extracted as $mediaId) {
                $mediaIds[] = $mediaId;
            }
        }

        $uniqueIds = array_values(array_unique($mediaIds));

        if ($uniqueIds === []) {
            return collect();
        }

        return MediaAsset::query()
            ->with('media')
            ->whereIn('id', $uniqueIds)
            ->get()
            ->keyBy('id');
    }
}
