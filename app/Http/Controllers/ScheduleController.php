<?php

namespace App\Http\Controllers;

use App\Models\Anime;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function __invoke(): View
    {
        $days = collect(range(0, 6))->map(fn ($offset) => now()->startOfDay()->addDays($offset));

        return view('schedule', [
            'days' => $days,
            'airing' => Anime::published()->select(Anime::CARD_COLUMNS)
                ->whereBetween('next_airing_at', [$days->first(), $days->last()->copy()->endOfDay()])
                ->orderBy('next_airing_at')
                ->get()
                ->groupBy(fn ($anime) => $anime->next_airing_at->toDateString()),
        ]);
    }
}
