@php
    $src = $src ?? app(\App\Support\HomeSource::class);
    $w = $src->wrapper('education');
    $items = $src->content('edu_items');
    $eyebrow = $src->value('edu_eyebrow');
    $heading = $src->value('edu_heading', 'Education & certifications');
    $hc = $src->textColor('education', 'heading');
    $bc = $src->textColor('education', 'body');
    $icons = $src->enabled('edu_show_icons');
@endphp
@if ($items->isNotEmpty())
<section id="education" class="site-section {{ $w['themed'] ? 'is-themed' : '' }}" style="{!! $w['style'] !!}{{ $hc ? '--sec-h:'.$hc.';' : '' }}{{ $bc ? '--sec-p:'.$bc.';' : '' }}">
    <x-section-bg-media :mode="$w['mode']" :url="$w['media']" />
    <div class="site-wrap" style="position:relative;z-index:1;">
        @if ($eyebrow)<p class="site-kicker">{{ $eyebrow }}</p>@endif
        <h2 class="site-h2">{{ $heading }}</h2>
        <div class="site-cards">
            @foreach ($items as $it)
                @php $ic = \App\Support\Icons::resolve($it); @endphp
                <article class="site-card">
                    <h3>@if ($icons)<x-row-icon :icon="$ic" />@endif{{ $ic['title'] }}</h3>
                    @if ($it->details)<p>{{ $it->details }}</p>@endif
                    @if ($it->description)<p class="site-meta">{{ $it->description }}</p>@endif
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif
