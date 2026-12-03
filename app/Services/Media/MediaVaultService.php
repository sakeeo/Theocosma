<?php

namespace App\Services\Media;

use App\Models\MediaAsset;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaVaultService
{
    public const int MAX_SIZE_BYTES = 5 * 1024 * 1024; // 5 MB

    /**
     * @var list<string>
     */
    public const array ALLOWED_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
        'image/svg+xml',
        'application/pdf',
    ];

    public function __construct(
        private readonly SvgSanitizerService $svgSanitizer,
        private readonly MediaUsageService $mediaUsageService,
    ) {}

    /**
     * @param  array{title?: ?string, alt_text?: ?string, caption?: ?string}  $meta
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function upload(UploadedFile $file, User $uploader, array $meta = []): MediaAsset
    {
        $size = (int) $file->getSize();
        if ($size <= 0 || $size > self::MAX_SIZE_BYTES) {
            throw ValidationException::withMessages([
                'file' => 'File size must not exceed 5 MB.',
            ]);
        }

        $realMime = $this->detectRealMimeType($file);

        if (! in_array($realMime, self::ALLOWED_MIME_TYPES, true)) {
            throw ValidationException::withMessages([
                'file' => sprintf('File type "%s" is not allowed.', $realMime),
            ]);
        }

        if ($realMime === 'image/svg+xml' && ! $uploader->hasAnyRole(['Super Admin', 'Admin'])) {
            throw new AuthorizationException('Only Admin or Super Admin can upload SVG files.');
        }

        $width = null;
        $height = null;
        if (str_starts_with($realMime, 'image/') && $realMime !== 'image/svg+xml') {
            $dimensions = @getimagesize($file->getRealPath());
            if (is_array($dimensions)) {
                $width = (int) $dimensions[0];
                $height = (int) $dimensions[1];
            }
        }

        $originalBaseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $title = isset($meta['title']) && trim((string) $meta['title']) !== ''
            ? trim((string) $meta['title'])
            : ($originalBaseName !== '' ? Str::title(str_replace(['-', '_'], ' ', $originalBaseName)) : 'Untitled Media');

        return DB::transaction(function () use ($file, $uploader, $meta, $realMime, $size, $width, $height, $title): MediaAsset {
            $asset = MediaAsset::query()->create([
                'title' => $title,
                'alt_text' => isset($meta['alt_text']) && trim((string) $meta['alt_text']) !== ''
                    ? trim((string) $meta['alt_text'])
                    : null,
                'caption' => isset($meta['caption']) && trim((string) $meta['caption']) !== ''
                    ? trim((string) $meta['caption'])
                    : null,
                'mime_type' => $realMime,
                'size_bytes' => $size,
                'width' => $width,
                'height' => $height,
                'uploaded_by' => $uploader->id,
            ]);

            $fileName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) ?: 'media')
                .'-'.Str::lower(Str::random(6))
                .'.'.($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin');

            if ($realMime === 'image/svg+xml') {
                $rawSvg = (string) file_get_contents($file->getRealPath());
                $sanitizedSvg = $this->svgSanitizer->sanitize($rawSvg);
                $svgFileName = pathinfo($fileName, PATHINFO_FILENAME).'.svg';

                $asset->addMediaFromString($sanitizedSvg)
                    ->usingFileName($svgFileName)
                    ->toMediaCollection('default');

                $asset->update(['size_bytes' => strlen($sanitizedSvg)]);
            } else {
                $asset->addMedia($file->getRealPath())
                    ->usingFileName($fileName)
                    ->toMediaCollection('default');
            }

            activity('media')
                ->causedBy($uploader)
                ->performedOn($asset)
                ->log('uploaded');

            return $asset->fresh(['media']) ?? $asset;
        });
    }

    /**
     * @throws ValidationException
     */
    public function delete(MediaAsset $asset, ?User $actor = null): void
    {
        $usages = $this->mediaUsageService->getUsages($asset);

        if ($usages->isNotEmpty()) {
            $locations = $usages
                ->map(static fn ($usage): string => $usage->describe())
                ->implode(', ');

            throw ValidationException::withMessages([
                'media' => 'Media asset cannot be deleted because it is still in use by: '.$locations,
            ]);
        }

        DB::transaction(function () use ($asset, $actor): void {
            $assetId = $asset->id;
            $title = $asset->title;

            $asset->clearMediaCollection('default');
            $asset->delete();

            if ($actor !== null) {
                activity('media')
                    ->causedBy($actor)
                    ->withProperties(['media_asset_id' => $assetId, 'title' => $title])
                    ->log('deleted');
            }
        });
    }

    private function detectRealMimeType(UploadedFile $file): string
    {
        $realPath = $file->getRealPath();
        $detected = $file->getMimeType() ?? 'application/octet-stream';

        if ($realPath !== false && is_readable($realPath)) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $finfoMime = finfo_file($finfo, $realPath);
                finfo_close($finfo);
                if (is_string($finfoMime) && $finfoMime !== '') {
                    $detected = $finfoMime;
                }
            }

            // finfo often detects SVG without XML declaration as text/plain or text/html or image/svg
            if (in_array($detected, ['image/svg', 'text/plain', 'text/xml', 'application/xml', 'text/html'], true)) {
                $head = (string) file_get_contents($realPath, false, null, 0, 512);
                if (str_contains(strtolower($head), '<svg') && strtolower($file->getClientOriginalExtension()) === 'svg') {
                    return 'image/svg+xml';
                }
            }
        }

        return $detected;
    }
}
