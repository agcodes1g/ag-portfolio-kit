@php
    $src = $src ?? app(\App\Support\HomeSource::class);
    $w = $src->wrapper('footer');
    $name = $src->name();
    $showName = $src->enabled('footer_show_name');
    $tag = $src->enabled('footer_show_tagline') ? $src->value('footer_tagline') : '';
    $showCredit = $src->enabled('footer_show_credit');
    $credit = $src->value('footer_credit');
    $fc = $src->textColor('footer', 'footer_text');
    $links = $src->content('footer_links')->map(function ($r) use ($src) { $r->safe = \App\Support\Url::safe($r->details);
        if ($r->safe && str_starts_with($r->safe, '#') && ! $src->isPage() && ! request()->routeIs('home')) { $r->safe = route('home').$r->safe; }
        return $r; })->filter(fn ($r) => $r->safe && $r->heading !== '');
    if (! $src->enabled('footer_show_links')) { $links = collect(); }
@endphp
<footer class="site-footer" style="{!! $w['style'] !!}{{ $fc ? '--foot-text:'.$fc.';' : '' }}">
    @if ($showName || $tag || $links->isNotEmpty())
    <div class="site-wrap site-footer__bar">
        <div>@if ($showName)<strong>{{ $name }}</strong>@endif @if ($tag)<p>{{ $tag }}</p>@endif</div>
        @if ($links->isNotEmpty())
            <div class="site-social">
                @foreach ($links as $r)<x-contact-link :href="$r->safe" :label="$r->heading" />@endforeach
            </div>
        @endif
    </div>
    @endif
    @if ($showCredit)<div class="site-wrap site-footer__copy">{{ $credit ?: '© '.date('Y').' '.$name }}</div>@endif
</footer>
