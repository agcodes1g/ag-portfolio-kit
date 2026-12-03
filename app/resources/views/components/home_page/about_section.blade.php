@php
    $src = $src ?? app(\App\Support\HomeSource::class);
    $w = $src->wrapper('about');
    $heading = $src->value('about_heading', 'About me');
    $body    = $src->single('about_body')?->details;
    $image   = $src->image('about_image');
    $tags    = $src->pipeList('about_tags');
    $points  = $src->content('about_points');
    $hc = $src->textColor('about', 'heading');
    $bc = $src->textColor('about', 'body');
@endphp
@if ($body || $image || $tags || $points->isNotEmpty() || $src->single('about_heading'))
<section id="about" class="site-section {{ $w['themed'] ? 'is-themed' : '' }}" style="{!! $w['style'] !!}{{ $hc ? '--sec-h:'.$hc.';' : '' }}{{ $bc ? '--sec-p:'.$bc.';' : '' }}">
    <x-section-bg-media :mode="$w['mode']" :url="$w['media']" />
    <div class="site-wrap site-about {{ $image ? 'has-image' : '' }}" style="position:relative;z-index:1;">
        @if ($image)<img class="site-about__img" src="{{ $image }}" alt="" loading="lazy">@endif
        <div>
            <h2 class="site-h2">{{ $heading }}</h2>
            @if ($body)
                @foreach (preg_split('/\R{2,}/', trim($body)) as $para)<p class="site-prose">{!! nl2br(e($para)) !!}</p>@endforeach
            @endif
            @if ($tags)<div class="site-tags">@foreach ($tags as $t)<span>{{ $t }}</span>@endforeach</div>@endif
            @if ($points->isNotEmpty())
                <ul class="site-points">@foreach ($points as $p)<li>{{ $p->heading }}</li>@endforeach</ul>
            @endif
        </div>
    </div>
</section>
@endif
