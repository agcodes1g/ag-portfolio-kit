@php
    $src = $src ?? app(\App\Support\HomeSource::class);
    $w = $src->wrapper('ai_infra');
    $items = $src->content('ai_items');
    $eyebrow = $src->value('ai_eyebrow');
    $heading = $src->value('ai_heading', 'AI & infrastructure');
    $intro = $src->value('ai_intro');
    $hc = $src->textColor('ai_infra', 'heading');
    $bc = $src->textColor('ai_infra', 'body');
    $icons = $src->enabled('ai_show_icons');
@endphp
@if ($items->isNotEmpty())
<section id="ai_infra" class="site-section {{ $w['themed'] ? 'is-themed' : '' }}" style="{!! $w['style'] !!}{{ $hc ? '--sec-h:'.$hc.';' : '' }}{{ $bc ? '--sec-p:'.$bc.';' : '' }}">
    <x-section-bg-media :mode="$w['mode']" :url="$w['media']" />
    <div class="site-wrap" style="position:relative;z-index:1;">
        @if ($eyebrow)<p class="site-kicker">{{ $eyebrow }}</p>@endif
        <h2 class="site-h2">{{ $heading }}</h2>
        @if ($intro)<p class="site-prose">{{ $intro }}</p>@endif
        <div class="site-cards">
            @foreach ($items as $it)
                @php $ic = \App\Support\Icons::resolve($it); @endphp
                <article class="site-card"><h3>@if ($icons)<x-row-icon :icon="$ic" />@endif{{ $ic['title'] }}</h3>@if ($it->details)<p>{{ $it->details }}</p>@endif</article>
            @endforeach
        </div>
    </div>
</section>
@endif
