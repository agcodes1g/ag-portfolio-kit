@props(['theme' => 'auto', 'size' => 'normal'])
@if (!empty(config('services.turnstile.site_key')))
    @once
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endonce
    <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}"
         data-theme="{{ $theme }}" data-size="{{ $size }}" style="margin:12px 0;"></div>
    @error('cf-turnstile-response')
        <div style="color:#ef4444;font-size:.75rem;margin-top:4px;">{{ $message }}</div>
    @enderror
@endif
