<?php

namespace App\Livewire;

use App\Enums\AnimeFormat;
use App\Enums\AnimeStatus;
use App\Models\Anime;
use App\Models\Genre;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class BrowseAnime extends Component
{
    use WithPagination;

    private const FILTERS = ['q', 'genre', 'format', 'status', 'tahun', 'urut', 'tonton'];

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $genre = '';

    #[Url(except: '')]
    public string $format = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $tahun = '';

    #[Url(except: 'populer')]
    public string $urut = 'populer';

    #[Url(except: false)]
    public bool $tonton = false;

    public function updated(string $property): void
    {
        if (in_array($property, self::FILTERS, true)) {
            $this->resetPage();
        }
    }

    public function clear(): void
    {
        $this->reset(self::FILTERS);
        $this->resetPage();
    }

    /** @return array<string, mixed> filters with unknown values dropped */
    private function filters(): array
    {
        $validator = Validator::make($this->only(self::FILTERS), [
            'q' => ['string', 'max:100'],
            'genre' => ['string', 'max:50'],
            'format' => ['nullable', Rule::enum(AnimeFormat::class)],
            'status' => ['nullable', Rule::enum(AnimeStatus::class)],
            'tahun' => ['nullable', 'integer', 'between:1900,2100'],
            'urut' => [Rule::in(array_keys(Anime::SORTS))],
            'tonton' => ['boolean'],
        ]);

        return array_filter(array_diff_key($validator->getData(), $validator->errors()->messages()));
    }

    public function render(): View
    {
        $filters = $this->filters();
        $animes = Anime::published()->select(Anime::CARD_COLUMNS)->filter($filters)->paginate(30);
        $genres = Genre::orderBy('name')->get(['id', 'name', 'slug']);
        $genre = $genres->firstWhere('slug', $filters['genre'] ?? null);
        $page = $animes->currentPage();

        $heading = match (true) {
            isset($filters['q']) => "Hasil untuk “{$filters['q']}”",
            $genre !== null => "Anime {$genre->name}",
            default => 'Jelajahi anime',
        };

        // Real links, so the list also works for crawlers and "open in new tab".
        $animes->withPath(route('anime.index'))->appends($filters);

        return view('livewire.browse-anime', [
            'animes' => $animes,
            'genres' => $genres,
            'years' => Anime::published()->whereNotNull('season_year')->distinct()->orderByDesc('season_year')->pluck('season_year'),
            'heading' => $heading,
        ])->layout('components.layout', [
            'title' => $heading.($page > 1 ? ", halaman {$page}" : ''),
            'description' => ($genre ? "Daftar anime {$genre->name}" : 'Daftar anime').' lengkap dengan rating IMDb, status tayang, dan tempat menonton resmi.',
            // Only the plain list and single genre pages are worth indexing.
            'noindex' => array_diff_key($filters, ['genre' => 1, 'urut' => 1]) !== [] || $this->urut !== 'populer',
            'canonical' => route('anime.index', array_filter(['genre' => $genre?->slug, 'page' => $page > 1 ? $page : null])),
        ]);
    }
}
