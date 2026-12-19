<?php

namespace App\Http\Controllers\Dash;

use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Episode;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('dash.home', [
            'counts' => [
                'Judul anime' => Anime::count(),
                'Bisa ditonton' => Anime::has('episodes')->count(),
                'Episode' => Episode::count(),
                'Punya rating IMDb' => Anime::whereNotNull('imdb_rating')->count(),
                'Disembunyikan' => Anime::where('is_published', false)->count(),
            ],
            'lastSync' => Anime::latest('synced_at')->first(['id', 'synced_at'])?->synced_at,
            'missing' => Anime::whereNotNull('next_airing_at')->doesntHave('episodes')->orderByDesc('popularity')->limit(8)->get(),
            'recent' => Episode::with('anime:id,title')->latest()->limit(8)->get(),
        ]);
    }
}
