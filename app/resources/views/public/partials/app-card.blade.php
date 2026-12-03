<article class="site-card site-card--app">
    @if ($item->images->first())
        <a href="{{ route('apps.show', $item->slug) }}"><img class="site-card__img" src="{{ $item->images->first()->url() }}" alt="{{ $item->images->first()->alt ?: $item->title }}" loading="lazy"></a>
    @endif
    <h3><a href="{{ route('apps.show', $item->slug) }}">{{ $item->title }}</a></h3>
    @if ($item->summary)<p>{{ $item->summary }}</p>@endif
    <div class="site-card__links">
        <a href="{{ route('apps.show', $item->slug) }}">{{ \App\Models\PlaceOption::value('showcase_details_label', 'Details') }}</a>
        @if ($item->linkUrl())<a class="site-btn site-btn--sm" href="{{ $item->linkUrl() }}" target="_blank" rel="noopener noreferrer">{{ $item->url_label ?: 'Visit' }} &nearr;</a>@endif
    </div>
</article>
