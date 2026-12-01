{{-- Fuente RSS de Actualidad AK (/actualidad/feed): las últimas 20 publicaciones. --}}
{{-- "<" y "?" separados: con short_open_tag activo (el hosting) Blade no compilaría la línea. --}}
{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title>Actualidad · {{ $site['name'] }}</title>
        <link>{{ route('news') }}</link>
        <description>{{ $site['description'] }}</description>
        <language>es-PE</language>
        <atom:link href="{{ route('news.feed') }}" rel="self" type="application/rss+xml" />
@foreach ($posts as $post)
        <item>
            <title>{{ $post->title }}</title>
            <link>{{ $post->url() }}</link>
            <guid isPermaLink="true">{{ $post->url() }}</guid>
            <pubDate>{{ $post->published_at->toRfc2822String() }}</pubDate>
            <category>{{ $post->categoryLabel() }}</category>
            <description>{{ $post->summary(300) }}</description>
        </item>
@endforeach
    </channel>
</rss>
