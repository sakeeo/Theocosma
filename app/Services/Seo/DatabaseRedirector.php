<?php

namespace App\Services\Seo;

use App\Models\Redirect;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Spatie\MissingPageRedirector\Redirector\Redirector;
use Symfony\Component\HttpFoundation\Request;

class DatabaseRedirector implements Redirector
{
    public const string CACHE_KEY = 'cms.redirects';

    /**
     * @return array<string, array{0: string, 1: int}>
     */
    public function getRedirectsFor(Request $request): array
    {
        /** @var array<string, array{0: string, 1: int}> $redirects */
        $redirects = Cache::rememberForever(self::CACHE_KEY, static function (): array {
            if (! Schema::hasTable('redirects')) {
                return [];
            }

            $map = [];
            $rows = Redirect::query()
                ->where('is_active', true)
                ->get(['source_path', 'destination_url', 'status_code']);

            foreach ($rows as $row) {
                $map[$row->source_path] = [$row->destination_url, $row->status_code];
            }

            return $map;
        });

        return $redirects;
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
