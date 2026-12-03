<?php

namespace App\Models;

use App\Enums\MenuTarget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;
use Staudenmeir\LaravelAdjacencyList\Eloquent\HasRecursiveRelationships;

/**
 * @property int $id
 * @property int $menu_id
 * @property int|null $parent_id
 * @property int|null $page_id
 * @property string $label
 * @property string|null $url
 * @property MenuTarget $target
 * @property int $sort_order
 * @property bool $is_active
 * @property-read Page|null $page
 */
class MenuItem extends Model implements Sortable
{
    use HasRecursiveRelationships;
    use SortableTrait;

    /**
     * @var array<string, mixed>
     */
    public array $sortable = [
        'order_column_name' => 'sort_order',
        'sort_when_creating' => false,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'menu_id',
        'parent_id',
        'page_id',
        'label',
        'url',
        'target',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'menu_id' => 'integer',
            'parent_id' => 'integer',
            'page_id' => 'integer',
            'target' => MenuTarget::class,
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return Builder<static>
     */
    public function buildSortQuery(): Builder
    {
        return static::query()
            ->where('menu_id', $this->menu_id)
            ->where('parent_id', $this->parent_id);
    }

    /**
     * @return BelongsTo<Menu, $this>
     */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    /**
     * @return BelongsTo<Page, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function resolvedUrl(): string
    {
        if ($this->page_id !== null && $this->relationLoaded('page') && $this->page !== null) {
            return $this->page->is_homepage
                ? '/'
                : '/'.ltrim($this->page->slug, '/');
        }

        return $this->url !== null && $this->url !== '' ? $this->url : '#';
    }
}
