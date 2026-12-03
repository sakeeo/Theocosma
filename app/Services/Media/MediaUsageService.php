<?php

namespace App\Services\Media;

use App\Models\MediaAsset;
use App\Models\MediaUsage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class MediaUsageService
{
    /**
     * Synchronize media usages for a given usable entity.
     *
     * @param  array<string, int|null>  $usages  Map of field_key => media_asset_id
     */
    public function sync(string $usableType, int $usableId, array $usages): void
    {
        DB::transaction(function () use ($usableType, $usableId, $usages): void {
            MediaUsage::query()
                ->where('usable_type', $usableType)
                ->where('usable_id', $usableId)
                ->delete();

            $candidateIds = array_values(array_unique(array_filter(
                $usages,
                static fn (?int $id): bool => $id !== null && $id > 0
            )));

            $existingIds = $candidateIds === []
                ? []
                : MediaAsset::query()->whereIn('id', $candidateIds)->pluck('id')->all();

            $rows = [];
            $now = now();

            foreach ($usages as $fieldKey => $mediaAssetId) {
                if ($mediaAssetId === null || ! in_array($mediaAssetId, $existingIds, true)) {
                    continue;
                }

                $rows[] = [
                    'media_asset_id' => $mediaAssetId,
                    'usable_type' => $usableType,
                    'usable_id' => $usableId,
                    'field_key' => $fieldKey,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($rows !== []) {
                MediaUsage::query()->insert($rows);
            }
        });
    }

    public function clear(string $usableType, int $usableId): void
    {
        MediaUsage::query()
            ->where('usable_type', $usableType)
            ->where('usable_id', $usableId)
            ->delete();
    }

    /**
     * @return Collection<int, MediaUsage>
     */
    public function getUsages(MediaAsset $asset): Collection
    {
        return $asset->usages()->orderBy('usable_type')->orderBy('usable_id')->get();
    }
}
