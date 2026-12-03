@php
    $src = $src ?? app(\App\Support\HomeSource::class);
    $w = $src->wrapper('contact');
    $eyebrow = $src->value('contact_eyebrow');
    $headLines = preg_split('/\R/', $src->value('contact_heading', 'Get in touch'));
    $head1 = array_shift($headLines);
    $intro = $src->value('contact_intro');
    $address = $src->enabled('show_address') ? $src->value('address') : '';
    // The message form exists only on the main home page, and only while its switch is on.
    $showForm = ! $src->isPage() && $src->enabled('show_form');
    // Buttons: active rows only (inactive rows are filtered out by the source); each URL must pass the scheme allow-list.
    $links = $src->content('contact_links')->map(function ($r) {
        $r->safe = \App\Support\Url::safe($r->details);
        return $r;
    })->filter(fn ($r) => $r->safe && $r->heading !== '');
    $hc = $src->textColor('contact', 'heading');
    $bc = $src->textColor('contact', 'body');
    $icons = $src->enabled('contact_show_icons');
@endphp
<section id="contact" class="site-section site-section--contact {{ $w['themed'] ? 'is-themed' : '' }}" style="{!! $w['style'] !!}{{ $hc ? '--sec-h:'.$hc.';' : '' }}{{ $bc ? '--sec-p:'.$bc.';' : '' }}">
    <x-section-bg-media :mode="$w['mode']" :url="$w['media']" />
    <div class="site-wrap site-contact-head" style="position:relative;z-index:1;">
        @if ($eyebrow)<p class="site-kicker">{{ $eyebrow }}</p>@endif
        <h2 class="site-h2">{{ $head1 }}@foreach ($headLines as $l)<br><em>{{ $l }}</em>@endforeach</h2>
        @if ($intro)<p class="site-prose site-prose--center">{{ $intro }}</p>@endif
        @if ($links->isNotEmpty())
            <div class="site-linkbtns">
                @foreach ($links as $r)
                    <x-contact-link :href="$r->safe" :label="$r->heading" :icon="$icons ? \App\Support\Icons::resolve($r, 'description') : null" />
                @endforeach
            </div>
        @endif
        @if ($address)<p class="site-address">{!! nl2br(e($address)) !!}</p>@endif
    </div>
    @if ($showForm)
        <div class="site-wrap site-formwrap" style="position:relative;z-index:1;">
            <form class="site-form" method="POST" action="{{ route('contact.send') }}">
                @csrf
                {{-- honeypot: real visitors never see or fill this --}}
                <input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;">
                <label>Name <input name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name"></label>
                <label>Email <input type="email" name="email" value="{{ old('email') }}" required maxlength="150" autocomplete="email"></label>
                <label>Message <textarea name="message" rows="5" required maxlength="3000">{{ old('message') }}</textarea></label>
                @if ($errors->any())<p class="site-form__err">{{ $errors->first() }}</p>@endif
                <x-turnstile theme="auto" />
                <button class="site-btn" type="submit">{{ $src->value('contact_send_label', 'Send message') }}</button>
            </form>
        </div>
    @endif
</section>
