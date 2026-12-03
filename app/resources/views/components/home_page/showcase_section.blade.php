@php
    use App\Models\PlaceOption;
    use App\Models\ShowcaseItem;
    use App\Support\SectionAppearance;

    $w = SectionAppearance::wrapper('showcase');
    $items = ShowcaseItem::published()->with('images')->orderBy('sort_order')->latest('id')->take(6)->get();
    $heading = PlaceOption::value('showcase_heading', 'Apps & projects');
    $intro = PlaceOption::value('showcase_intro');
    $hc = SectionAppearance::textColor('showcase', 'heading', '');
    $bc = SectionAppearance::textColor('showcase', 'body', '');
@endphp
@if ($items->isNotEmpty())
<section id="showcase" class="site-section {{ $w['themed'] ? 'is-themed' : '' }}" style="{!! $w['style'] !!}{{ $hc ? '--sec-h:'.$hc.';' : '' }}{{ $bc ? '--sec-p:'.$bc.';' : '' }}">
    <x-section-bg-media :mode="$w['mode']" :url="$w['media']" />
    <div class="site-wrap" style="position:relative;z-index:1;">
        <h2 class="site-h2">{{ $heading }}</h2>
        @if ($intro)<p class="site-prose">{{ $intro }}</p>@endif
        <div class="site-cards">
            @foreach ($items as $item)@include('public.partials.app-card', ['item' => $item])@endforeach
        </div>
        <p style="margin-top:1.5rem"><a class="site-btn site-btn--ghost" href="{{ route('apps.index') }}">{{ PlaceOption::value('showcase_all_label', 'All apps') }}</a></p>
    </div>
</section>
@endif
