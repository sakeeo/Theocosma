<?php

namespace App\Services\Seo;

use App\Models\Redirect;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RedirectService
{
    /**
     * @param  array{source_path: string, destination_url: string, status_code: int, is_active?: bool}  $data
     *
     * @throws ValidationException
     */
    public function save(array $data, User $actor, ?Redirect $redirect = null): Redirect
    {
        $sourcePath = Redirect::normalizePath($data['source_path']);
        $destinationUrl = trim($data['destination_url']);
        $normalizedDestinationPath = str_starts_with($destinationUrl, '/')
            ? Redirect::normalizePath($destinationUrl)
            : null;

        if ($normalizedDestinationPath !== null && $sourcePath === $normalizedDestinationPath) {
            throw ValidationException::withMessages([
                'destination_url' => 'Destination URL cannot be the same as the source path.',
            ]);
        }

        if ($normalizedDestinationPath !== null) {
            $createsLoop = Redirect::query()
                ->where('source_path', $normalizedDestinationPath)
                ->when($redirect !== null, fn ($q) => $q->where('id', '!=', $redirect->id))
                ->get(['destination_url'])
                ->contains(static function (Redirect $existing) use ($sourcePath): bool {
                    if (! str_starts_with($existing->destination_url, '/')) {
                        return false;
                    }

                    return Redirect::normalizePath($existing->destination_url) === $sourcePath;
                });

            if ($createsLoop) {
                throw ValidationException::withMessages([
                    'destination_url' => 'This redirect creates a circular redirect loop.',
                ]);
            }
        }

        return DB::transaction(function () use ($sourcePath, $destinationUrl, $data, $actor, $redirect): Redirect {
            $isNew = $redirect === null;
            $model = $redirect ?? new Redirect;

            $model->fill([
                'source_path' => $sourcePath,
                'destination_url' => $destinationUrl,
                'status_code' => (int) $data['status_code'],
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);
            $model->save();

            activity('redirects')
                ->causedBy($actor)
                ->performedOn($model)
                ->withProperties([
                    'source_path' => $sourcePath,
                    'destination_url' => $destinationUrl,
                    'status_code' => $model->status_code,
                ])
                ->log($isNew ? 'created' : 'updated');

            DatabaseRedirector::flush();

            return $model;
        });
    }

    public function delete(Redirect $redirect, User $actor): void
    {
        DB::transaction(function () use ($redirect, $actor): void {
            activity('redirects')
                ->causedBy($actor)
                ->performedOn($redirect)
                ->withProperties(['source_path' => $redirect->source_path])
                ->log('deleted');

            $redirect->delete();
            DatabaseRedirector::flush();
        });
    }
}
