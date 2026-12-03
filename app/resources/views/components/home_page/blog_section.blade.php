@php
    use App\Models\PlaceOption;
    use App\Models\Post;
    use App\Support\SectionAppearance;

    $w = SectionAppearance::wrapper('blog');
    $posts = Post::published()->with('topics')->latest('published_at')->latest('id')->take(3)->get();
    $heading = PlaceOption::value('blog_heading', 'From the blog');
    $intro = PlaceOption::value('blog_intro');
    $hc = SectionAppearance::textColor('blog', 'heading', '');
    $bc = SectionAppearance::textColor('blog', 'body', '');
@endphp
@if ($posts->isNotEmpty())
<section id="blog" class="site-section {{ $w['themed'] ? 'is-themed' : '' }}" style="{!! $w['style'] !!}{{ $hc ? '--sec-h:'.$hc.';' : '' }}{{ $bc ? '--sec-p:'.$bc.';' : '' }}">
    <x-section-bg-media :mode="$w['mode']" :url="$w['media']" />
    <div class="site-wrap" style="position:relative;z-index:1;">
        <h2 class="site-h2">{{ $heading }}</h2>
        @if ($intro)<p class="site-prose">{{ $intro }}</p>@endif
        <div class="site-cards">
            @foreach ($posts as $post)@include('public.partials.post-card', ['post' => $post])@endforeach
        </div>
        <p style="margin-top:1.5rem"><a class="site-btn site-btn--ghost" href="{{ route('blog.index') }}">{{ PlaceOption::value('blog_all_label', 'All posts') }}</a></p>
    </div>
</section>
@endif
