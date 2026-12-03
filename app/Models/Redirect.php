<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $source_path
 * @property string $destination_url
 * @property int $status_code
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Redirect extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'source_path',
        'destination_url',
        'status_code',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public static function normalizePath(string $path): string
    {
        $trimmed = trim($path);
        $parsedPath = parse_url($trimmed, PHP_URL_PATH);
        $clean = is_string($parsedPath) && $parsedPath !== '' ? $parsedPath : $trimmed;
        $clean = '/'.ltrim($clean, '/');

        return $clean !== '/' ? rtrim($clean, '/') : '/';
    }
}
