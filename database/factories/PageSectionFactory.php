<?php

namespace Database\Factories;

use App\Models\Page;
use App\Models\PageSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PageSection>
 */
class PageSectionFactory extends Factory
{
    protected $model = PageSection::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'page_id' => Page::factory(),
            'type' => 'hero',
            'title' => 'Hero Section',
            'content' => [
                'headline' => fake()->sentence(5),
                'subheadline' => fake()->sentence(10),
            ],
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
