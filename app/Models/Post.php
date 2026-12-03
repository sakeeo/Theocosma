<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Settings\GeneralSettings;
use App\Settings\SeoDefaultSettings;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use RalphJSmit\Laravel\SEO\Support\HasSEO;
use RalphJSmit\Laravel\SEO\Support\SEOData;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

/**
 * @property int $id
 * @property int|null $category_id
 * @property int|null $author_id
 * @property int|null $featured_media_id
 * @property string $title
 * @property string $slug
 * @property string|null $excerpt
 * @property string|null $content
 * @property ContentStatus $status
 * @property Carbon|null $published_at
 */
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory;

    use HasSEO;
    use HasSlug;
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'author_id',
        'featured_media_id',
        'title',
        'slug',
        'excerpt',
        'content',
        'status',
        'published_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
        ];
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('title')
            ->saveSlugsTo('slug')
            ->doNotGenerateSlugsOnUpdate();
    }

    /**
     * @param  Builder<Post>  $query
     * @return Builder<Post>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', ContentStatus::Published)
            ->where(function (Builder $sub): void {
                $sub->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @return BelongsTo<MediaAsset, $this>
     */
    public function featuredMedia(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'featured_media_id');
    }

    public function getDynamicSEOData(): SEOData
    {
        $generalSettings = app(GeneralSettings::class);
        $seoDefaults = app(SeoDefaultSettings::class);

        $siteName = $generalSettings->site_name ?: (string) config('app.name', 'Company Profile');
        $suffix = $seoDefaults->default_meta_title_suffix !== null && $seoDefaults->default_meta_title_suffix !== ''
            ? $seoDefaults->default_meta_title_suffix
            : " — {$siteName}";

        $seoRecord = $this->relationLoaded('seo') ? $this->getRelation('seo') : null;
        $customTitle = is_object($seoRecord) && ! empty($seoRecord->title) ? (string) $seoRecord->title : null;
        $customDescription = is_object($seoRecord) && ! empty($seoRecord->description) ? (string) $seoRecord->description : null;
        $customCanonical = is_object($seoRecord) && ! empty($seoRecord->canonical_url) ? (string) $seoRecord->canonical_url : null;
        $customRobots = is_object($seoRecord) && ! empty($seoRecord->robots) ? (string) $seoRecord->robots : null;
        $customImage = is_object($seoRecord) && ! empty($seoRecord->image) ? (string) $seoRecord->image : null;

        if ($customImage === null && $this->relationLoaded('featuredMedia') && $this->featuredMedia !== null) {
            $customImage = $this->featuredMedia->url('og') ?: null;
        }

        if ($customImage === null && $seoDefaults->default_og_media_id !== null) {
            $defaultOg = MediaAsset::query()->with('media')->find($seoDefaults->default_og_media_id);
            $customImage = $defaultOg?->url('og') ?: null;
        }

        $fallbackCanonical = route('public.blog.show', ['post' => $this->slug]);
        $authorName = $this->relationLoaded('author') && $this->author !== null ? $this->author->name : null;

        return new SEOData(
            title: $customTitle ?? ($this->title.$suffix),
            description: $customDescription ?? ($this->excerpt ?: $seoDefaults->default_meta_description),
            author: $authorName,
            image: $customImage,
            url: $fallbackCanonical,
            published_time: $this->published_at,
            modified_time: $this->updated_at,
            canonical_url: $customCanonical ?? $fallbackCanonical,
            robots: $customRobots ?? 'index, follow',
            site_name: $siteName,
            type: 'article',
        );
    }
}
