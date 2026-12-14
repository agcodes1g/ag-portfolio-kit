@php
    $src = $src ?? app(\App\Support\HomeSource::class);

    $w = $src->wrapper('hero');
    $variant = $src->variant('hero') ?? 'left';
    $eyebrow  = $src->value('hero_eyebrow');
    $lines    = preg_split('/\R/', $src->value('hero_banner', "Building thoughtful,\nmodern software."));
    $first    = array_shift($lines);
    $lead     = $src->value('hero_subheading');
    $cta1 = $src->single('hero_cta_primary');
    $cta2 = $src->single('hero_cta_secondary');
    $stats = $src->content('hero_stats');
    $hc = $src->textColor('hero', 'headline');
    $lc = $src->textColor('hero', 'lead');

    // Optional side card: own switch (default OFF); only renders when on AND it has something to show.
    $cardTitle = $src->value('hero_card_title');
    $cardText  = $src->value('hero_card_text');
    $cardImg   = $src->image('hero_card_image');
    $cardLabel = $src->value('hero_card_label');
    $cardLink  = $src->single('hero_card_link');
    $cardHref  = $cardLink && $cardLink->heading ? \App\Support\Url::safe($cardLink->details ?: '') : null;
    $showCard  = $src->enabled('hero_card_show', false) && ($cardTitle || $cardText || $cardImg);
    $showPanel = $variant === 'split' && $stats->isNotEmpty();
    $hasSide   = $showCard || $showPanel;

    // A picture, GIF or video background is darkened, so the outline button needs light text in light mode too.
    // Textures are not photos (the film-grain one is also a url(...)), hence the mode check.
    $onPhoto = $w['media'] || ($w['mode'] === 'image' && str_contains($w['style'], 'url('));
@endphp
{{-- $w['style'] is built only from validated colours, config textures, a storage path and a whitelisted font: safe raw. --}}
<section id="hero" class="site-hero site-hero--{{ $variant }} {{ $w['themed'] ? 'is-themed' : '' }}"
         style="{!! $w['style'] !!}{{ $hc ? '--hero-h:'.$hc.';' : '' }}{{ $lc ? '--hero-p:'.$lc.';' : '' }}">
    <x-section-bg-media :mode="$w['mode']" :url="$w['media']" />
    <div class="site-wrap site-hero__grid {{ $hasSide && $variant !== 'centered' ? 'has-side' : '' }}" style="position:relative;z-index:1;">
        <div class="site-hero__copy{{ $onPhoto ? ' on-photo' : '' }}">
            @if ($eyebrow)<span class="site-eyebrow"><i></i>{{ $eyebrow }}</span>@endif
            <h1>{{ $first }}@foreach ($lines as $l)<br><em>{{ $l }}</em>@endforeach</h1>
            @if ($lead !== '')<p class="site-lead">{{ $lead }}</p>@endif
            <div class="site-hero__ctas">
                @if ($cta1 && $cta1->heading && ($h = \App\Support\Url::safe($cta1->details ?: '#contact')))<a class="site-btn" href="{{ $h }}">{{ $cta1->heading }}</a>@endif
                @if ($cta2 && $cta2->heading && ($h = \App\Support\Url::safe($cta2->details ?: '#about')))<a class="site-btn site-btn--ghost" href="{{ $h }}">{{ $cta2->heading }}</a>@endif
            </div>
            @if ($variant !== 'split' && $stats->isNotEmpty())
                <ul class="site-stats">
                    @foreach ($stats as $row)<li><b>{{ $row->heading }}</b><span>{{ $row->details }}</span></li>@endforeach
                </ul>
            @endif
        </div>
        @if ($hasSide)
            <aside class="site-hero__side">
                @if ($showCard)
                    <div class="site-hero__card">
                        @if ($cardImg)<img src="{{ $cardImg }}" alt="" loading="lazy">@endif
                        <div class="site-hero__card-body">
                            @if ($cardLabel)<span class="site-eyebrow"><i></i>{{ $cardLabel }}</span>@endif
                            @if ($cardTitle)<h3>{{ $cardTitle }}</h3>@endif
                            @if ($cardText)<p>{!! nl2br(e($cardText)) !!}</p>@endif
                            @if ($cardHref)<a class="site-btn site-btn--ghost" href="{{ $cardHref }}" @if (\App\Support\Url::external($cardHref)) target="_blank" rel="noopener noreferrer" @endif>{{ $cardLink->heading }}</a>@endif
                        </div>
                    </div>
                @endif
                @if ($showPanel)
                    <ul class="site-hero__panel">
                        @foreach ($stats as $row)<li><span>{{ $row->details }}</span><b>{{ $row->heading }}</b></li>@endforeach
                    </ul>
                @endif
            </aside>
        @endif
    </div>
</section>
