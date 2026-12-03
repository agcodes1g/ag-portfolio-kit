@php
    $src = $src ?? app(\App\Support\HomeSource::class);
    $w = $src->wrapper('header');
    $name = $src->name();
    $logo = $src->image('logo');
    $cta = $src->single('nav_cta');
    $navColor = $src->textColor('header', 'nav_text');

    if ($src->isPage()) {
        // Sub-portfolio page: NO link to the main site. Only anchors within this page, plus the optional Home link.
        $links = collect(['about' => 'About', 'skills' => 'Skills', 'ai_infra' => 'AI & Infra', 'experience' => 'Experience', 'education' => 'Education', 'contact' => 'Contact'])
            ->filter(fn ($label, $key) => $src->active($key))
            ->map(fn ($label, $key) => [$src->value('menu_'.$key, $label), '#'.$key]);
        $brandHref = null;
    } else {
        // Menu links exist only for sections that are switched on (same active() rule as the page itself).
        $links = collect([
            'about' => ['About', route('home').'#about'],
            'skills' => ['Skills', route('home').'#skills'],
            'showcase' => ['Projects', route('apps.index')],
            'ai_infra' => ['AI & Infra', route('home').'#ai_infra'],
            'experience' => ['Experience', route('home').'#experience'],
            'blog' => ['Blog', route('blog.index')],
            'contact' => ['Contact', route('home').'#contact'],
        ])->filter(fn ($l, $key) => $src->active($key))
          ->map(fn ($l, $key) => [$src->value('menu_'.$key, $l[0]), $l[1]]);
        $brandHref = route('home');
    }
    $ctaHref = $cta ? \App\Support\Url::safe($cta->details ?: '#contact') : null;
    // "#contact" means the home page's section: from Apps or Blog the link has to go there first.
    if ($ctaHref && str_starts_with($ctaHref, '#') && ! $src->isPage() && ! request()->routeIs('home')) {
        $ctaHref = route('home').$ctaHref;
    }
@endphp
<header class="site-header" style="{!! $w['style'] !!}{{ $navColor ? '--nav-text:'.$navColor.';' : '' }}">
    <div class="site-wrap site-header__bar">
        @if ($brandHref)
            <a href="{{ $brandHref }}" class="site-brand">@if ($logo)<img src="{{ $logo }}" alt="{{ $name }}" height="34">@else<span>{{ $name }}</span>@endif</a>
        @else
            <span class="site-brand">@if ($logo)<img src="{{ $logo }}" alt="{{ $name }}" height="34">@else<span>{{ $name }}</span>@endif</span>
        @endif
        <nav class="site-nav" aria-label="Main">
            @if ($src->homeLink())<a href="{{ $src->homeLink() }}">Home</a>@endif
            @foreach ($links as $key => [$label, $href])<a href="{{ $href }}">{{ $label }}</a>@endforeach
            <button type="button" class="site-theme" data-theme-toggle aria-label="Toggle light / dark mode"><span class="site-theme__dot"></span></button>
            @if ($cta && $cta->heading && $ctaHref)<a class="site-btn site-btn--sm" href="{{ $ctaHref }}">{{ $cta->heading }}</a>@endif
        </nav>
    </div>
</header>
