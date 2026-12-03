<?php

namespace App\Http\Requests\Admin;

use App\Enums\ContentStatus;
use App\Models\Page;
use App\Rules\NotReservedSlug;
use App\Support\PageSectionRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $page = $this->route('page');

        if ($user === null || ! $page instanceof Page || ! $user->can('update', $page)) {
            return false;
        }

        if ($this->input('status') === ContentStatus::Published->value && ! $user->can('pages.publish')) {
            return false;
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Page $page */
        $page = $this->route('page');
        $registry = app(PageSectionRegistry::class);
        $forbiddenParentIds = $page->descendantsAndSelf()->pluck('id')->all();

        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'alpha_dash',
                new NotReservedSlug,
                Rule::unique('pages', 'slug')->ignore($page->id),
            ],
            'parent_id' => [
                'nullable',
                'integer',
                'exists:pages,id',
                Rule::notIn($forbiddenParentIds),
            ],
            'template' => ['required', 'string', Rule::in(Page::TEMPLATES)],
            'status' => ['required', Rule::enum(ContentStatus::class)],
            'is_homepage' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'sections' => ['nullable', 'array'],
            'sections.*.id' => ['nullable', 'integer'],
            'sections.*.type' => ['required', 'string', Rule::in($registry->types())],
            'sections.*.title' => ['nullable', 'string', 'max:255'],
            'sections.*.is_active' => ['nullable', 'boolean'],
            'sections.*.content' => ['nullable', 'array'],
        ];

        $sections = $this->input('sections', []);
        if (is_array($sections)) {
            foreach ($sections as $index => $section) {
                if (is_array($section) && isset($section['type']) && is_string($section['type']) && $registry->isRegistered($section['type'])) {
                    $rules = array_merge($rules, $registry->rulesFor($section['type'], "sections.{$index}.content"));
                }
            }
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'parent_id.not_in' => 'A page cannot be assigned to itself or one of its descendants.',
        ];
    }
}
