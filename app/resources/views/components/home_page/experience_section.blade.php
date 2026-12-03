@php
    $src = $src ?? app(\App\Support\HomeSource::class);
    $w = $src->wrapper('experience');
    $items = $src->content('exp_items');
    $eyebrow = $src->value('exp_eyebrow');
    $heading = $src->value('exp_heading', 'Experience');
    $hc = $src->textColor('experience', 'heading');
    $bc = $src->textColor('experience', 'body');
@endphp
@if ($items->isNotEmpty())
<section id="experience" class="site-section {{ $w['themed'] ? 'is-themed' : '' }}" style="{!! $w['style'] !!}{{ $hc ? '--sec-h:'.$hc.';' : '' }}{{ $bc ? '--sec-p:'.$bc.';' : '' }}">
    <x-section-bg-media :mode="$w['mode']" :url="$w['media']" />
    <div class="site-wrap" style="position:relative;z-index:1;">
        @if ($eyebrow)<p class="site-kicker">{{ $eyebrow }}</p>@endif
        <h2 class="site-h2">{{ $heading }}</h2>
        <ol class="site-timeline">
            @foreach ($items as $it)
                <li>
                    @if ($it->description)<span class="site-timeline__when">{{ $it->description }}</span>@endif
                    <h3>{{ $it->heading }}</h3>
                    @if ($it->details)
                        @foreach (preg_split('/\R{2,}/', trim($it->details)) as $para)<p>{!! nl2br(e($para)) !!}</p>@endforeach
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
</section>
@endif
