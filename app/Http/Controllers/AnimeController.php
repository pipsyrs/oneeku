<?php

namespace App\Http\Controllers;

use App\Models\Anime;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AnimeController extends Controller
{
    public function __invoke(Anime $anime): View
    {
        Gate::authorize('view', $anime);
        $anime->load('genres', 'episodes');

        return view('anime.show', [
            'anime' => $anime,
            'similar' => Anime::published()->select(Anime::CARD_COLUMNS)
                ->whereKeyNot($anime->id)
                ->withCount(['genres as shared' => fn ($q) => $q->whereKey($anime->genres->modelKeys())])
                ->orderByDesc('shared')->orderByDesc('popularity')->limit(6)->get(),
        ]);
    }
}
