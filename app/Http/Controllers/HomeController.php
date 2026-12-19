<?php

namespace App\Http\Controllers;

use App\Models\Anime;
use Illuminate\View\View;

class HomeController extends Controller
{
    private const HERO_SIZE = 5;

    public function __invoke(): View
    {
        $cards = fn () => Anime::published()->select(Anime::CARD_COLUMNS);

        return view('home', [
            'heroes' => Anime::published()
                ->whereNotNull('cover_url')
                ->with('genres')
                ->withCount('episodes')
                ->orderByDesc('is_featured')
                ->orderByRaw('exists (select 1 from episodes where episodes.anime_id = animes.id) desc')
                ->orderByDesc('popularity')
                ->limit(self::HERO_SIZE)
                ->get(),
            'watchable' => $cards()->has('episodes')->withCount('episodes')->withMax('episodes', 'created_at')
                ->orderByDesc('episodes_max_created_at')->orderByDesc('popularity')->limit(12)->get(),
            'today' => $cards()->whereBetween('next_airing_at', [now()->startOfDay(), now()->endOfDay()])
                ->orderBy('next_airing_at')->limit(12)->get(),
            'season' => $cards()->whereNotNull('next_airing_at')->orderByDesc('popularity')->limit(12)->get(),
            // Seasons share one IMDb entry, so keep a single row per IMDb id.
            'topRated' => $cards()->addSelect('imdb_id', 'imdb_votes')->where('imdb_votes', '>=', 10000)
                ->orderByDesc('imdb_rating')->orderByDesc('imdb_votes')->orderBy('season_year')->limit(40)->get()
                ->unique('imdb_id')->take(10),
        ]);
    }
}
