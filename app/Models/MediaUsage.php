<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MediaUsage extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'media_asset_id',
        'usable_type',
        'usable_id',
        'field_key',
    ];

    /**
     * @return BelongsTo<MediaAsset, $this>
     */
    public function mediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }

    public function describe(): string
    {
        return sprintf('%s#%d (%s)', $this->usable_type, $this->usable_id, $this->field_key);
    }
}
