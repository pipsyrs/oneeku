<?php

namespace App\Http\Controllers;

use App\Models\Anime;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WatchController extends Controller
{
    public function __invoke(Anime $anime, int $number): View
    {
        Gate::authorize('view', $anime);

        $episodes = $anime->episodes()->get();
        $index = $episodes->search(fn ($episode) => $episode->number === $number);
        abort_if($index === false, 404);

        return view('anime.watch', [
            'anime' => $anime,
            'episodes' => $episodes,
            'episode' => $episodes[$index],
            'previous' => $episodes->get($index - 1),
            'next' => $episodes->get($index + 1),
        ]);
    }
}
