{!! '<' . '?xml version="1.0" encoding="UTF-8"?' . '>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    @foreach($staticPaths as $path)
    <url>
        <loc>{{ $appUrl }}{{ $path === '/' ? '' : $path }}</loc>
        <changefreq>weekly</changefreq>
    </url>
    @endforeach
    @foreach($posts as $post)
    <url>
        <loc>{{ $appUrl }}/blog/{{ $post->slug }}</loc>
        <lastmod>{{ ($post->updated_at ?? now())->toAtomString() }}</lastmod>
        <changefreq>monthly</changefreq>
    </url>
    @endforeach
</urlset>
