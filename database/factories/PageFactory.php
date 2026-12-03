<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Models\Page;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    protected $model = Page::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->words(3, true);

        return [
            'parent_id' => null,
            'title' => Str::title($title),
            'slug' => Str::slug($title),
            'template' => 'default',
            'status' => ContentStatus::Draft,
            'is_homepage' => false,
            'published_at' => null,
            'created_by' => User::factory(),
            'updated_by' => null,
        ];
    }
}
