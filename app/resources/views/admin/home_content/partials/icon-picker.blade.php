{{-- Icon choice for one repeater / button row. Expects $name (field prefix), $ic (Icons::resolve), $keep (saved row number or null). --}}
<div class="js-icon icon-pick">
    <label>Icon
        <select name="{{ $name }}[icon_type]" class="agui-table-select js-icon-type">
            @foreach (\App\Support\Icons::TYPES as $val => $label)<option value="{{ $val }}" @selected($ic['type'] === $val)>{{ $label }}</option>@endforeach
        </select></label>
    <span data-icon-for="set">
        <select name="{{ $name }}[icon_set]" class="agui-table-select js-icon-set" aria-label="Built-in icon">
            @foreach (\App\Support\Icons::SET as $val => $def)<option value="{{ $val }}" @selected($ic['type'] === 'set' && $ic['value'] === $val)>{{ $def[0] }}</option>@endforeach
        </select></span>
    <span class="js-icon-preview icon-preview"></span>
    <span data-icon-for="emoji"><input type="text" name="{{ $name }}[icon_emoji]" value="{{ $ic['type'] === 'emoji' ? $ic['value'] : '' }}" class="agui-form-control" maxlength="16" placeholder="🚀" aria-label="Emoji"></span>
    <span data-icon-for="image">
        @if ($ic['type'] === 'image')<img src="{{ asset('storage/'.$ic['value']) }}" alt="Current icon" class="icon-current">@endif
        <input type="file" name="{{ $name }}[icon_image]" accept="image/jpeg,image/png,image/webp" class="agui-form-control" aria-label="Icon image">
        <small class="muted">Square JPG, PNG or WebP, up to 1 MB and 2000×2000.</small></span>
    @if ($keep !== null)<input type="hidden" name="{{ $name }}[keep]" value="{{ $keep }}">@endif
</div>
