<?php

namespace Database\Factories;

use App\Models\MediaAsset;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MediaAsset>
 */
class MediaAssetFactory extends Factory
{
    protected $model = MediaAsset::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->words(3, true),
            'alt_text' => fake()->sentence(4),
            'caption' => null,
            'mime_type' => 'image/jpeg',
            'size_bytes' => fake()->numberBetween(10240, 204800),
            'width' => 1200,
            'height' => 630,
            'uploaded_by' => User::factory(),
        ];
    }
}
