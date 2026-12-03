@php
    $src = $src ?? app(\App\Support\HomeSource::class);
    $w = $src->wrapper('skills');
    $items = $src->content('skills_items');
    $heading = $src->value('skills_heading', 'Skills & expertise');
    $intro = $src->value('skills_intro');
    $hc = $src->textColor('skills', 'heading');
    $bc = $src->textColor('skills', 'body');
    $icons = $src->enabled('skills_show_icons');
@endphp
@if ($items->isNotEmpty())
<section id="skills" class="site-section {{ $w['themed'] ? 'is-themed' : '' }}" style="{!! $w['style'] !!}{{ $hc ? '--sec-h:'.$hc.';' : '' }}{{ $bc ? '--sec-p:'.$bc.';' : '' }}">
    <x-section-bg-media :mode="$w['mode']" :url="$w['media']" />
    <div class="site-wrap" style="position:relative;z-index:1;">
        <h2 class="site-h2">{{ $heading }}</h2>
        @if ($intro)<p class="site-prose">{{ $intro }}</p>@endif
        <div class="site-cards">
            @foreach ($items as $it)
                @php $ic = \App\Support\Icons::resolve($it); @endphp
                <article class="site-card">
                    <h3>@if ($icons)<x-row-icon :icon="$ic" />@endif{{ $ic['title'] }}</h3>
                    @if ($it->details)
                        @if (str_contains($it->details, '|'))
                            <div class="site-tags">@foreach (array_filter(array_map('trim', explode('|', $it->details))) as $t)<span>{{ $t }}</span>@endforeach</div>
                        @else<p>{{ $it->details }}</p>@endif
                    @endif
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif
