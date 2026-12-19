<?php

namespace App\Http\Controllers;

use App\Models\Anime;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $animes = Anime::published()->orderByDesc('popularity')->limit(50000 - 3)->toBase()->get(['slug', 'updated_at']);

        return response()->view('sitemap', ['animes' => $animes])->header('Content-Type', 'application/xml');
    }
}
