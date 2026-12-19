<?php

namespace Database\Factories;

use App\Enums\AnimeFormat;
use App\Enums\AnimeStatus;
use App\Enums\Season;
use App\Models\Anime;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Anime> */
class AnimeFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);

        return [
            'anilist_id' => fake()->unique()->numberBetween(1, 900000),
            'title' => $title,
            'slug' => Str::slug($title),
            'synopsis' => fake()->paragraph(),
            'format' => AnimeFormat::Tv,
            'status' => AnimeStatus::Finished,
            'season' => Season::Fall,
            'season_year' => 2024,
            'episodes_total' => 12,
            'popularity' => fake()->numberBetween(1, 100000),
        ];
    }
}
