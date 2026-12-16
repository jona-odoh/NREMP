{!! '<' . '?xml version="1.0" encoding="UTF-8"?' . '>' !!}
<rss version="2.0">
    <channel>
        <title>Rural Electrification Decision Support System — News and Insights</title>
        <link>{{ $appUrl }}/blog</link>
        <description>Rural Electrification Decision Support System updates and field insights for Nigeria.</description>
        <language>en-ng</language>
        @foreach($posts as $post)
        <item>
            <title>{{ $post->title }}</title>
            <link>{{ $appUrl }}/blog/{{ $post->slug }}</link>
            <guid>{{ $appUrl }}/blog/{{ $post->slug }}</guid>
            <pubDate>{{ ($post->published_at ?? $post->updated_at ?? now())->toRfc2822String() }}</pubDate>
            <description>{{ $post->excerpt }}</description>
        </item>
        @endforeach
    </channel>
</rss>
