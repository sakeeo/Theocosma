<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Settings\GeneralSettings;
use App\Settings\SeoDefaultSettings;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use RalphJSmit\Laravel\SEO\Support\HasSEO;
use RalphJSmit\Laravel\SEO\Support\SEOData;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;
use Staudenmeir\LaravelAdjacencyList\Eloquent\HasRecursiveRelationships;

class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use HasFactory;

    use HasRecursiveRelationships;
    use HasSEO;
    use HasSlug;
    use SoftDeletes;

    /**
     * @var list<string>
     */
    public const array TEMPLATES = [
        'default',
        'home',
        'about',
        'services',
        'contact',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'parent_id',
        'title',
        'slug',
        'template',
        'status',
        'is_homepage',
        'published_at',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
            'status' => ContentStatus::class,
            'is_homepage' => 'boolean',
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
     * @param  Builder<Page>  $query
     * @return Builder<Page>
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
     * @param  Builder<Page>  $query
     * @return Builder<Page>
     */
    public function scopeHomepage(Builder $query): Builder
    {
        return $query->where('is_homepage', true);
    }

    /**
     * @return HasMany<PageSection, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(PageSection::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<PageSection, $this>
     */
    public function activeSections(): HasMany
    {
        return $this->hasMany(PageSection::class)
            ->where('is_active', true)
            ->orderBy('sort_order');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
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

        if ($customImage === null && $seoDefaults->default_og_media_id !== null) {
            $defaultOg = MediaAsset::query()->with('media')->find($seoDefaults->default_og_media_id);
            $customImage = $defaultOg?->url('og') ?: null;
        }

        $fallbackCanonical = $this->is_homepage
            ? url('/')
            : route('public.pages.show', ['slug' => $this->slug]);

        return new SEOData(
            title: $customTitle ?? ($this->title.$suffix),
            description: $customDescription ?? $seoDefaults->default_meta_description,
            image: $customImage,
            url: $fallbackCanonical,
            canonical_url: $customCanonical ?? $fallbackCanonical,
            robots: $customRobots ?? 'index, follow',
            site_name: $siteName,
            type: 'website',
        );
    }
}
