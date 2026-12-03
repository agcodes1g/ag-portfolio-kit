{{-- Per-section appearance form: background (default / colour / texture / photo / video / animated), text colours, font.
     Expects: $key, $roles, $entry (current appearance entry or null), $action (form URL). --}}
@php
    $entry = $entry ?? [];
    $mode = $entry['bg_mode'] ?? 'default';
    $color = $entry['bg_color'] ?? null;
    $texture = $entry['bg_texture'] ?? '';
    $path = $entry['bg_image_path'] ?? null;
    $mediaUrl = $path ? asset('storage/'.$path) : null;
    $curFont = $entry['font'] ?? 'default';
    $idp = 'appear-'.$key.'-'.substr(md5($action), 0, 6);
@endphp
<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="agui-mt-md">
    @csrf
    <p class="agui-form-hint">Optional. Leave on "Default" and this section keeps the site look.</p>

    <div class="agui-form-group">
        <label class="agui-form-label" for="{{ $idp }}-mode">Background</label>
        <select name="bg_mode" id="{{ $idp }}-mode" class="agui-form-control js-bg-mode">
            @foreach (['default' => 'Default', 'color' => 'Solid colour', 'texture' => 'Texture (pattern)', 'image' => 'Photo', 'video' => 'Video (short looping clip)', 'animated' => 'Animated image (GIF/WebP)'] as $val => $label)
                <option value="{{ $val }}" @selected($mode === $val)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="agui-form-group js-bg-color" @style(['display:none' => ! in_array($mode, ['color', 'texture'], true)])>
        <label class="agui-form-label" for="{{ $idp }}-color">Colour <span class="muted">(for a texture: the base colour under the pattern)</span></label>
        <input type="color" name="bg_color" id="{{ $idp }}-color" value="{{ $color ?: '#0b1020' }}" style="height:42px;width:100px;padding:2px;">
    </div>

    <div class="agui-form-group js-bg-texture" @style(['display:none' => $mode !== 'texture'])>
        <label class="agui-form-label">Texture</label>
        <div class="tex-grid">
            @foreach (config('portfolio.textures') as $tk => $t)
                <label class="tex-opt">
                    <input type="radio" name="bg_texture" value="{{ $tk }}" @checked($texture === $tk)>
                    <span class="tex-swatch" style="background-color:#0b1020;background-image:{!! $t['css'] !!};{{ $t['size'] ? 'background-size:'.$t['size'].';' : '' }}"></span>
                    {{ $t['label'] }}
                </label>
            @endforeach
        </div>
    </div>

    <div class="agui-form-group js-bg-media" @style(['display:none' => ! in_array($mode, ['image', 'video', 'animated'], true)])>
        <label class="agui-form-label" for="{{ $idp }}-media">{{ $mode === 'video' ? 'Video file' : ($mode === 'animated' ? 'Animated image file' : 'Photo') }}</label>
        @if ($mediaUrl)
            <div class="agui-mb-sm">
                @if ($mode === 'video')<video src="{{ $mediaUrl }}" style="max-height:90px" muted></video>
                @else<img src="{{ $mediaUrl }}" alt="" style="max-height:90px;border:1px solid var(--ash-line);padding:4px;background:#fff;">@endif
            </div>
            <label style="display:block;font-size:.85rem;margin-bottom:.5rem;"><input type="checkbox" name="remove_bg_media" value="1"> Remove this file</label>
        @endif
        <input type="file" name="bg_media" id="{{ $idp }}-media" class="agui-form-control js-bg-media-input"
               accept="{{ $mode === 'video' ? 'video/mp4,video/webm' : ($mode === 'animated' ? 'image/gif,image/webp' : 'image/jpeg,image/png,image/webp') }}">
        <p class="agui-form-hint js-bg-media-hint">
            @if ($mode === 'video') MP4 or WebM, up to 20 MB: a short, silent, looping clip (autoplays muted).
            @elseif ($mode === 'animated') GIF or WebP, up to 8 MB.
            @else JPG, PNG or WebP, up to 5 MB. @endif
        </p>
    </div>

    <div class="agui-form-group">
        <label class="agui-form-label" for="{{ $idp }}-font">Font</label>
        <select name="font" id="{{ $idp }}-font" class="agui-form-control">
            @foreach (config('portfolio.fonts') as $fk => $f)
                <option value="{{ $fk }}" @selected($curFont === $fk)>{{ $f['label'] }}</option>
            @endforeach
        </select>
    </div>

    @if (! empty($roles))
        <div class="agui-form-group">
            <label class="agui-form-label">Text colours</label>
            <p class="agui-form-hint">Leave as is to keep this section's normal colour. (Tick "Use" to apply.)</p>
            <div style="display:flex;flex-wrap:wrap;gap:1rem;">
                @foreach ($roles as $role => $roleLabel)
                    @php $current = $entry['text_colors'][$role] ?? ''; @endphp
                    <label style="display:flex;flex-direction:column;gap:.3rem;font-size:.85rem;">{{ $roleLabel }}
                        <input type="color" name="text_colors[{{ $role }}]" value="{{ $current ?: '#ffffff' }}" style="height:36px;width:70px;padding:2px;" @disabled(! $current) class="js-tc">
                        <span><input type="checkbox" class="js-tc-use" @checked($current)> Use</span>
                    </label>
                @endforeach
            </div>
        </div>
    @endif

    <div class="agui-btn-row agui-btn-row--left agui-mt-md"><button type="submit" class="agui-btn agui-btn-primary">Save Appearance</button></div>
</form>
<script>
(function () {
    var sel = document.getElementById('{{ $idp }}-mode'); if (!sel) return;
    var ACCEPT = { video: 'video/mp4,video/webm', animated: 'image/gif,image/webp', image: 'image/jpeg,image/png,image/webp' };
    var HINT = { video: 'MP4 or WebM, up to 20 MB: a short, silent, looping clip (autoplays muted).', animated: 'GIF or WebP, up to 8 MB.', image: 'JPG, PNG or WebP, up to 5 MB.' };
    var form = sel.closest('form');
    sel.addEventListener('change', function () {
        var m = this.value;
        form.querySelector('.js-bg-color').style.display = (m === 'color' || m === 'texture') ? '' : 'none';
        form.querySelector('.js-bg-texture').style.display = m === 'texture' ? '' : 'none';
        form.querySelector('.js-bg-media').style.display = ['image', 'video', 'animated'].indexOf(m) !== -1 ? '' : 'none';
        var input = form.querySelector('.js-bg-media-input'), hint = form.querySelector('.js-bg-media-hint');
        if (input && ACCEPT[m]) input.accept = ACCEPT[m]; if (hint && HINT[m]) hint.textContent = HINT[m];
    });
    form.querySelectorAll('.js-tc-use').forEach(function (cb) {
        cb.addEventListener('change', function () { cb.closest('label').querySelector('.js-tc').disabled = !cb.checked; });
    });
})();
</script>
