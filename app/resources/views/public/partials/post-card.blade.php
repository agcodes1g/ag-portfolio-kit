<article class="site-card site-card--post">
    @if ($post->coverUrl())<a href="{{ route('blog.show', $post->slug) }}"><img class="site-card__img" src="{{ $post->coverUrl() }}" alt="" loading="lazy"></a>@endif
    <p class="site-meta">{{ ($post->published_at ?? $post->created_at)->format('j M Y') }}@foreach ($post->topics as $t) &middot; <a href="{{ route('blog.topic', $t->slug) }}">{{ $t->name }}</a>@endforeach</p>
    <h3><a href="{{ route('blog.show', $post->slug) }}">{{ $post->title }}</a></h3>
    @if ($post->excerpt)<p>{{ $post->excerpt }}</p>@endif
</article>
