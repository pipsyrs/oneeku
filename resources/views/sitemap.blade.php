{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach (['home', 'anime.index', 'schedule'] as $name)
    <url><loc>{{ route($name) }}</loc></url>
@endforeach
@foreach ($animes as $anime)
    <url><loc>{{ route('anime.show', $anime->slug) }}</loc><lastmod>{{ Illuminate\Support\Carbon::parse($anime->updated_at)->toAtomString() }}</lastmod></url>
@endforeach
</urlset>
