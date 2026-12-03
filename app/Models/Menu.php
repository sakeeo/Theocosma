<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    /**
     * @var array<string, string>
     */
    public const array DEFAULT_LOCATIONS = [
        'header' => 'Header Navigation',
        'footer' => 'Footer Navigation',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'location',
    ];

    /**
     * @return HasMany<MenuItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class)->orderBy('sort_order');
    }
}
