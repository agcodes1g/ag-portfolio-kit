{{-- "Where should it go?" list placed directly before a link address box (filled in by the script on this screen). Expects $targets. --}}
<select class="agui-form-control agui-mb-sm js-linkpick" aria-label="Choose where the link goes">
    <option value="">Type my own address…</option>
    <optgroup label="A section on this page">
        @foreach ($targets['sections'] as $url => $label)<option value="{{ $url }}">{{ $label }}</option>@endforeach
    </optgroup>
    @if ($targets['pages'])
        <optgroup label="Another page of the site">
            @foreach ($targets['pages'] as $url => $label)<option value="{{ $url }}">{{ $label }}</option>@endforeach
        </optgroup>
    @endif
    <optgroup label="Contact or outside link (finish typing it below)">
        <option value="mailto:" data-prefix="1">An email address</option>
        <option value="tel:" data-prefix="1">A phone number</option>
        <option value="https://" data-prefix="1">Another website</option>
    </optgroup>
</select>
