<?php

namespace App\Http\Requests\Admin;

use App\Enums\MenuTarget;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateMenuItemsRequest extends FormRequest
{
    public const int MAX_DEPTH = 3;

    public function authorize(): bool
    {
        return $this->user()?->can('menus.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:120'],
            'items' => ['present', 'array'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $items = $this->input('items', []);
            if (! is_array($items)) {
                return;
            }

            $this->validateItemsRecursive($items, 'items', 1, $validator);
        });
    }

    /**
     * @param  array<int|string, mixed>  $items
     */
    private function validateItemsRecursive(array $items, string $prefix, int $depth, Validator $validator): void
    {
        $allowedTargets = array_map(static fn (MenuTarget $t): string => $t->value, MenuTarget::cases());

        foreach (array_values($items) as $index => $item) {
            $path = "{$prefix}.{$index}";

            if (! is_array($item)) {
                $validator->errors()->add($path, 'Menu item must be an object.');

                continue;
            }

            $label = trim((string) ($item['label'] ?? ''));
            if ($label === '' || mb_strlen($label) > 120) {
                $validator->errors()->add("{$path}.label", 'Menu item label is required and must be at most 120 characters.');
            }

            $target = (string) ($item['target'] ?? MenuTarget::Self->value);
            if (! in_array($target, $allowedTargets, true)) {
                $validator->errors()->add("{$path}.target", 'Invalid link target.');
            }

            $pageId = $item['page_id'] ?? null;
            $url = isset($item['url']) ? trim((string) $item['url']) : '';

            if ($pageId !== null && $pageId !== '') {
                if (! is_numeric($pageId)) {
                    $validator->errors()->add("{$path}.page_id", 'Invalid page reference.');
                }
            } elseif ($url !== '') {
                if (! $this->isSafeUrl($url)) {
                    $validator->errors()->add("{$path}.url", 'URL must start with /, #, http://, https://, mailto:, or tel:.');
                }
            } else {
                $validator->errors()->add("{$path}.url", 'Either a linked page or a URL is required.');
            }

            $children = $item['children'] ?? [];
            if (is_array($children) && count($children) > 0) {
                if ($depth >= self::MAX_DEPTH) {
                    $validator->errors()->add("{$path}.children", 'Menu nesting cannot exceed '.self::MAX_DEPTH.' levels.');
                } else {
                    $this->validateItemsRecursive($children, "{$path}.children", $depth + 1, $validator);
                }
            }
        }
    }

    private function isSafeUrl(string $url): bool
    {
        $normalized = preg_replace('/[\x00-\x1F\x7F]+/', '', trim($url)) ?? '';
        if ($normalized === '') {
            return false;
        }

        if (str_starts_with($normalized, '/') && ! str_starts_with($normalized, '//')) {
            return true;
        }

        if (str_starts_with($normalized, '#')) {
            return true;
        }

        return (bool) preg_match('/^(https?:\/\/|mailto:|tel:)/i', $normalized);
    }
}
