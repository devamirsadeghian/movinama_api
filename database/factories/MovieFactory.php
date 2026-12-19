<?php

namespace Database\Factories;

use App\Enums\MovieStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Movie>
 */
class MovieFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->words(3, true);

        return [
            'title_fa' => fake()->words(3, true),
            'title_en' => $title,
            'slug' => fake()->unique()->slug(),
            'description' => fake()->paragraph(),
            'poster' => fake()->imageUrl(),
            'backdrop' => fake()->imageUrl(),
            'trailer_url' => fake()->url(),
            'video_url' => null,
            'release_year' => fake()->numberBetween(2000, 2026),
            'duration' => fake()->numberBetween(80, 200),
            'imdb_id' => fake()->unique()->regexify('tt[0-9]{7}'),
            'imdb_rating' => fake()->randomFloat(1, 1, 10),
            'age_rating' => 'PG-13',
            'status' => MovieStatus::published->value,
            'is_featured' => false,
            'views_count' => 0,
            'director_id' => null,
        ];
    }
}
