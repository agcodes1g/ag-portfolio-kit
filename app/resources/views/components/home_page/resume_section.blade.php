@php
    $src = $src ?? app(\App\Support\HomeSource::class);
    $resume = \App\Support\Resumes::offered($src);
    $mode = \App\Support\Resumes::mode();
    $w = $src->wrapper('resume');
    $eyebrow = $src->value('resume_eyebrow');
    $heading = $src->value('resume_heading', 'Resume');
    $intro = $src->value('resume_intro');
    $button = $src->value('resume_button', \App\Support\Resumes::BUTTON[$mode]);
    $notice = $src->value('resume_notice', 'Your e-mail address is recorded with this request. It is not added to any mailing list.');
    $hc = $src->textColor('resume', 'heading');
    $bc = $src->textColor('resume', 'body');
    $ready = session('resume_ready');
    $errs = $errors->getBag('resume');
@endphp
@if ($resume)
<section id="resume" class="site-section {{ $w['themed'] ? 'is-themed' : '' }}" style="{!! $w['style'] !!}{{ $hc ? '--sec-h:'.$hc.';' : '' }}{{ $bc ? '--sec-p:'.$bc.';' : '' }}">
    <x-section-bg-media :mode="$w['mode']" :url="$w['media']" />
    <div class="site-wrap site-resume" style="position:relative;z-index:1;">
        @if ($eyebrow)<p class="site-kicker">{{ $eyebrow }}</p>@endif
        <h2 class="site-h2">{{ $heading }}</h2>
        @if ($intro)<p class="site-prose">{{ $intro }}</p>@endif

        @if (session('resume_sent'))
            <p class="site-resume__ok" role="status">{{ session('resume_sent') }}</p>
        @elseif ($ready)
            <p class="site-resume__ok" role="status">Your resume is ready.</p>
            <a class="site-btn" href="{{ $ready['url'] }}" target="_blank" rel="noopener noreferrer">{{ $ready['mode'] === 'view' ? 'Open resume' : 'Download resume' }} &nearr;</a>
            @if ($ready['mode'] === 'download')<script>window.addEventListener('load', function () { window.location.href = @json($ready['url']); });</script>@endif
        @else
            <details class="site-resume__box" @if ($errs->any()) open @endif>
                <summary class="site-btn">{{ $button }}</summary>
                <form class="site-form site-resume__form" method="POST" action="{{ route('resume.request') }}">
                    @csrf
                    @if ($src->isPage())<input type="hidden" name="page" value="{{ $src->page()->slug }}">@endif
                    {{-- honeypot: real visitors never see or fill this --}}
                    <input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;">
                    <label>Your e-mail <input type="email" name="email" value="{{ $errs->any() ? old('email') : '' }}" required maxlength="150" autocomplete="email"></label>
                    @if ($errs->any())<p class="site-form__err">{{ $errs->first() }}</p>@endif
                    <x-turnstile theme="auto" />
                    <button class="site-btn" type="submit">{{ $mode === 'email' ? 'Send it to me' : ($mode === 'view' ? 'Continue' : 'Download') }}</button>
                    <p class="site-resume__notice">{{ $notice }}</p>
                </form>
            </details>
        @endif
    </div>
</section>
@endif
