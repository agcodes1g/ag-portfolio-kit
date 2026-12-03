@props(['href', 'label', 'icon' => null, 'class' => null])
{{-- mailto:/tel: links are not written into the page as plain text while Anti-scraping is on: the real link and label
     travel in data-ob (base64) and public/js/site.js puts them in place in a real browser. Everything else is a normal link. --}}
@if (\App\Support\AntiScrape::shouldShield($href))
    <a href="#contact" rel="nofollow" data-ob="{{ \App\Support\AntiScrape::pack($href, $label) }}" @if ($class) class="{{ $class }}" @endif>
        @if ($icon)<x-row-icon :icon="$icon" />@endif<span data-ob-label>Contact</span>
    </a>
@else
    <a href="{{ $href }}" @if ($class) class="{{ $class }}" @endif @if (\App\Support\Url::external($href)) target="_blank" rel="noopener noreferrer" @endif>
        @if ($icon)<x-row-icon :icon="$icon" />@endif{{ $label }}
    </a>
@endif
