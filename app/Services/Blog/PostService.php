<?php

namespace App\Services\Blog;

use App\Enums\ContentStatus;
use App\Models\Post;
use App\Models\User;
use App\Services\Content\HtmlSanitizerService;
use App\Services\Media\MediaUsageService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class PostService
{
    public function __construct(
        private readonly HtmlSanitizerService $htmlSanitizer,
        private readonly MediaUsageService $mediaUsageService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     */
    public function save(array $data, User $actor, ?Post $post = null): Post
    {
        $statusValue = (string) ($data['status'] ?? ContentStatus::Draft->value);
        $status = ContentStatus::from($statusValue);

        if ($status === ContentStatus::Published && ! $actor->can('posts.publish')) {
            throw new AuthorizationException('You do not have permission to publish posts.');
        }

        $cleanContent = $this->htmlSanitizer->clean(isset($data['content']) ? (string) $data['content'] : null);
        $featuredMediaId = isset($data['featured_media_id']) && $data['featured_media_id'] !== ''
            ? (int) $data['featured_media_id']
            : null;
        $categoryId = isset($data['category_id']) && $data['category_id'] !== ''
            ? (int) $data['category_id']
            : null;

        $publishedAt = $data['published_at'] ?? null;
        if ($status === ContentStatus::Published && empty($publishedAt)) {
            $publishedAt = ($post !== null && $post->published_at !== null) ? $post->published_at : now();
        }

        return DB::transaction(function () use ($data, $actor, $post, $status, $cleanContent, $featuredMediaId, $categoryId, $publishedAt): Post {
            $isNew = $post === null;
            $model = $post ?? new Post;

            $model->fill([
                'title' => (string) $data['title'],
                'category_id' => $categoryId,
                'featured_media_id' => $featuredMediaId,
                'excerpt' => isset($data['excerpt']) && trim((string) $data['excerpt']) !== '' ? trim((string) $data['excerpt']) : null,
                'content' => $cleanContent,
                'status' => $status,
                'published_at' => $publishedAt,
            ]);

            if ($isNew) {
                $model->author_id = $actor->id;
            }

            if (isset($data['slug']) && trim((string) $data['slug']) !== '') {
                $model->slug = trim((string) $data['slug']);
            }

            $model->save();

            $this->mediaUsageService->sync(Post::class, $model->id, [
                'featured_media_id' => $featuredMediaId,
            ]);

            activity('posts')
                ->causedBy($actor)
                ->performedOn($model)
                ->withProperties(['status' => $status->value])
                ->log($isNew ? 'created' : 'updated');

            return $model;
        });
    }

    public function delete(Post $post, User $actor): void
    {
        DB::transaction(function () use ($post, $actor): void {
            $this->mediaUsageService->clear(Post::class, $post->id);
            $post->delete();

            activity('posts')
                ->causedBy($actor)
                ->performedOn($post)
                ->log('deleted');
        });
    }
}
