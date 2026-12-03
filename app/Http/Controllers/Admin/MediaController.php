<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MediaUploadRequest;
use App\Http\Requests\Admin\UpdateMediaRequest;
use App\Models\MediaAsset;
use App\Models\User;
use App\Services\Media\MediaVaultService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;

class MediaController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly MediaVaultService $mediaVaultService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', MediaAsset::class);

        $search = trim((string) $request->query('q', ''));
        $type = trim((string) $request->query('type', ''));

        $assets = MediaAsset::query()
            ->with(['media', 'uploader', 'usages'])
            ->withCount('usages')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('title', 'like', '%'.$search.'%')
                        ->orWhere('alt_text', 'like', '%'.$search.'%');
                });
            })
            ->when($type === 'image', fn ($query) => $query->where('mime_type', 'like', 'image/%'))
            ->when($type === 'pdf', fn ($query) => $query->where('mime_type', 'application/pdf'))
            ->latest()
            ->paginate(24)
            ->withQueryString();

        return view('admin.media.index', [
            'assets' => $assets,
            'search' => $search,
            'type' => $type,
        ]);
    }

    public function picker(Request $request): JsonResponse
    {
        $this->authorize('viewAny', MediaAsset::class);

        $search = trim((string) $request->query('q', ''));
        $onlyImages = $request->boolean('images_only', false);

        $paginator = MediaAsset::query()
            ->with('media')
            ->withCount('usages')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('title', 'like', '%'.$search.'%')
                        ->orWhere('alt_text', 'like', '%'.$search.'%');
                });
            })
            ->when($onlyImages, fn ($query) => $query->where('mime_type', 'like', 'image/%'))
            ->latest()
            ->paginate(18);

        $items = $paginator->getCollection()->map(static fn (MediaAsset $asset): array => [
            'id' => $asset->id,
            'title' => $asset->title,
            'alt_text' => $asset->alt_text,
            'caption' => $asset->caption,
            'mime_type' => $asset->mime_type,
            'size_bytes' => $asset->size_bytes,
            'width' => $asset->width,
            'height' => $asset->height,
            'thumb_url' => $asset->url('thumb'),
            'url' => $asset->url(),
            'usages_count' => (int) ($asset->usages_count ?? 0),
        ])->values()->all();

        return response()->json([
            'data' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function store(MediaUploadRequest $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var UploadedFile $file */
        $file = $request->file('file');

        $asset = $this->mediaVaultService->upload($file, $user, [
            'title' => $request->string('title')->toString(),
            'alt_text' => $request->string('alt_text')->toString(),
            'caption' => $request->string('caption')->toString(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'data' => [
                    'id' => $asset->id,
                    'title' => $asset->title,
                    'alt_text' => $asset->alt_text,
                    'mime_type' => $asset->mime_type,
                    'thumb_url' => $asset->url('thumb'),
                    'url' => $asset->url(),
                    'width' => $asset->width,
                    'height' => $asset->height,
                    'usages_count' => 0,
                ],
            ], 201);
        }

        return redirect()
            ->route('admin.media.index')
            ->with('status', 'Media uploaded successfully.');
    }

    public function update(UpdateMediaRequest $request, MediaAsset $mediaAsset): RedirectResponse|JsonResponse
    {
        $mediaAsset->update($request->validated());

        activity('media')
            ->causedBy($request->user())
            ->performedOn($mediaAsset)
            ->log('updated');

        if ($request->expectsJson()) {
            return response()->json(['data' => $mediaAsset->fresh()]);
        }

        return redirect()
            ->route('admin.media.index')
            ->with('status', 'Media details updated.');
    }

    public function destroy(Request $request, MediaAsset $mediaAsset): RedirectResponse
    {
        $this->authorize('delete', $mediaAsset);

        /** @var User|null $actor */
        $actor = $request->user();

        $this->mediaVaultService->delete($mediaAsset, $actor);

        return redirect()
            ->route('admin.media.index')
            ->with('status', 'Media asset deleted.');
    }
}
