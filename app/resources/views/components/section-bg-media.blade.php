{{-- Renders the video/animated-image background layer for a themed section —
     the only modes that need a real element rather than a plain CSS
     background-image. Sits at z-index:0; the section's real content needs
     position:relative + z-index:1 or it renders behind this. --}}
@props(['mode', 'url', 'scrim' => 'dark'])
@if ($url && in_array($mode, ['video', 'animated'], true))
    <div class="site-section-bg-media" aria-hidden="true">
        @if ($mode === 'video')
            <video src="{{ $url }}" autoplay muted loop playsinline></video>
        @else
            <img src="{{ $url }}" alt="">
        @endif
        <div class="site-section-bg-media__scrim site-section-bg-media__scrim--{{ $scrim }}"></div>
    </div>
@endif
