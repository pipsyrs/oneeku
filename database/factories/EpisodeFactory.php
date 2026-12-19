<?php

namespace Database\Factories;

use App\Enums\VideoProvider;
use App\Models\Anime;
use App\Models\Episode;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Episode> */
class EpisodeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'anime_id' => Anime::factory(),
            'number' => 1,
            'provider' => VideoProvider::Youtube,
            'source' => Str::random(11),
        ];
    }
}
