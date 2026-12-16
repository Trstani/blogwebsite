<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; background-color: #f4f4f4; }
        .container { max-width: 600px; margin: 20px auto; background-color: #fff; padding: 40px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { color: #333; margin: 0 0 8px; font-size: 22px; }
        .lead { color: #666; margin: 0 0 24px; }
        .article { border-top: 1px solid #eee; padding: 18px 0; }
        .category { font-size: 11px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; color: #0891b2; }
        .title { font-size: 18px; font-weight: bold; margin: 4px 0; }
        .title a { color: #111; text-decoration: none; }
        .meta { font-size: 12px; color: #888; margin-bottom: 6px; }
        .excerpt { font-size: 14px; color: #555; margin: 0; }
        .btn { display: inline-block; background: #22d3ee; color: #000; font-weight: bold; text-decoration: none; padding: 12px 24px; border-radius: 8px; margin: 24px 0 8px; }
        .footer { margin-top: 30px; font-size: 12px; color: #888; border-top: 1px solid #eee; padding-top: 16px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>This week on Create Eve</h1>
        <p class="lead">The most read stories published in the last 7 days.</p>

        @foreach($articles as $article)
            <div class="article">
                @if($article->category)
                    <div class="category">{{ $article->category->name }}</div>
                @endif
                <div class="title">
                    <a href="{{ route('article.read', $article->slug) }}">{{ $article->title }}</a>
                </div>
                <div class="meta">
                    @if($article->author){{ $article->author->name }} &middot; @endif
                    {{ optional($article->published_at)->format('M d, Y') }}
                </div>
                @if($article->description)
                    <p class="excerpt">{{ \Illuminate\Support\Str::limit($article->description, 160) }}</p>
                @endif
            </div>
        @endforeach

        <p style="text-align:center;"><a class="btn" href="{{ $exploreUrl }}">Browse all articles</a></p>

        <div class="footer">
            You are receiving this because you subscribed to the Create Eve weekly digest.
            <a href="{{ $unsubscribeUrl }}">Unsubscribe</a><br>
            &copy; {{ date('Y') }} Create Eve
        </div>
    </div>
</body>
</html>
