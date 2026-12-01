{{-- Mapa del sitio (XML) para buscadores. Lo arma SitemapController. --}}
{{-- "<" y "?" separados: con short_open_tag activo (el hosting) Blade no compilaría la línea. --}}
{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($urls as $u)
    <url>
        <loc>{{ $u['loc'] }}</loc>
@if ($u['lastmod'])
        <lastmod>{{ $u['lastmod'] }}</lastmod>
@endif
        <priority>{{ $u['priority'] }}</priority>
    </url>
@endforeach
</urlset>
