@extends('layouts.admin')
@php
    // This screen edits EITHER the main home page ($page = null) OR one sub-portfolio page ($page = PortfolioPage).
    $isPage = $page !== null;
    $r = fn ($name, $key) => $isPage ? route('admin.pages.content.'.$name, [$page, $key]) : route('admin.home_content.'.$name, $key);
    $screenTitle = $isPage ? 'Page: '.$page->title : 'Home Page Content';
@endphp
@section('title', $screenTitle)
@section('content')

<div class="agui-page-header">
    <div>
        <h1>{{ $screenTitle }}</h1>
        <p class="agui-breadcrumb">
            @if ($isPage)<a href="{{ route('admin.pages.index') }}">Sub-portfolio pages</a> &rsaquo; {{ $page->title }}
            @else<a href="{{ route('admin.dashboard') }}">Dashboard</a> &rsaquo; Home Page Content @endif
        </p>
    </div>
    <div class="agui-page-header-actions">
        <a href="{{ $isPage ? $page->url() : route('home') }}" target="_blank" class="agui-btn agui-btn-secondary">View {{ $isPage ? 'page' : 'site' }} &nearr;</a>
    </div>
</div>

@if ($isPage) @include('admin.pages.settings') @endif

@if ($errors->any())<div class="agui-alert agui-alert-danger">{{ $errors->first() }}</div>@endif

@if (! $isPage && count($locales) > 1)
  <div class="agui-card agui-mb-md"><div class="agui-card-body" style="display:flex;align-items:center;gap:.75rem;flex-wrap:wrap;">
    <strong>Editing language:</strong>
    @foreach ($locales as $code => $meta)
      <a href="{{ route('admin.home_content.index', ['locale' => $code]) }}" class="agui-btn agui-btn-sm {{ $editLocale === $code ? 'agui-btn-primary' : 'agui-btn-outline' }}">{{ $meta['native'] ?? strtoupper($code) }}</a>
    @endforeach
  </div></div>
@endif

<div class="agui-card agui-mb-lg"><div class="agui-card-body">
    <input type="text" id="sectionSearch" class="agui-form-control" placeholder="Search sections and fields: hero, logo, phone, experience…" autocomplete="off">
    <p class="agui-form-hint agui-mt-sm">
      Each block is one section, top to bottom. Switch a section off to hide it completely. Edit it and press <strong>Save</strong>.
      @if ($isPage) This page is independent: its content and styling are separate from the main home page and other pages. @endif
    </p>
    <p id="searchEmpty" class="agui-mt-sm" hidden><em>No sections or fields match that search.</em></p>
</div></div>

@php $targets = \App\Support\LinkTargets::for($sections, $isPage); @endphp
@foreach ($sections as $key => $section)
  @php $searchText = strtolower($section['label'].' '.($section['blurb'] ?? '').' '.collect($section['slots'] ?? [])->pluck('label')->implode(' ')); @endphp
  <div id="section-{{ $key }}" class="agui-card agui-mb-lg js-section" data-search="{{ $searchText }}" data-title="{{ strtolower($section['label'].' '.($section['blurb'] ?? '')) }}">
    <div class="agui-card-header" style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;">
      <div>
        <h3 style="margin:0;"><span style="opacity:.5;font-weight:500;">{{ $loop->iteration }}.</span> {{ $section['label'] }}<a class="help-dot" href="{{ route('admin.manual') }}#section-{{ $key }}" target="_blank" title="Help for this section" aria-label="Help for the {{ $section['label'] }} section">?</a></h3>
        <p class="agui-form-hint" style="margin:.25rem 0 0;">{{ $section['blurb'] ?? '' }}</p>
      </div>
      <div style="display:flex;align-items:center;gap:.75rem;flex-wrap:wrap;">
        @if (! empty($section['variants']))
          <form method="POST" action="{{ $r('variant', $key) }}" style="display:flex;align-items:center;gap:.4rem;">@csrf
            <label class="agui-form-label" style="margin:0;font-size:.8rem;">Layout</label>
            <select name="variant" class="agui-table-select" onchange="this.form.submit()">
              @foreach ($section['variants'] as $vKey => $vLabel)<option value="{{ $vKey }}" @selected($section['variant'] === $vKey)>{{ $vLabel }}</option>@endforeach
            </select>
          </form>
        @endif
        @if ($section['toggleable'] ?? true)
          {{-- The status says how it is now; the button says what pressing it will do. --}}
          <span class="status-pill {{ $section['active'] ? 'is-on' : 'is-off' }}">{{ $section['active'] ? 'Shown' : 'Hidden' }}</span>
          <form method="POST" action="{{ $r('toggle', $key) }}">@csrf
            <input type="hidden" name="active" value="{{ $section['active'] ? '0' : '1' }}">
            <button class="agui-btn agui-btn-sm {{ $section['active'] ? 'btn-hide' : 'btn-show' }}" type="submit" aria-label="{{ $section['active'] ? 'Hide' : 'Show' }} the {{ $section['label'] }} section">{{ $section['active'] ? 'Hide' : 'Show' }}</button>
          </form>
        @else
          <span class="agui-badge">Always shown</span>
        @endif
        @if (! empty($section['slots']))
          @php $isOpen = ! $isPage && \App\Support\HomeSections::isPinnedOpen($key); @endphp
          <button type="button" class="agui-btn agui-btn-sm panel-toggle panel-toggle--content js-panel-toggle {{ $isOpen ? 'is-open' : '' }}" aria-expanded="{{ $isOpen ? 'true' : 'false' }}" aria-controls="editor-{{ $key }}"><span class="panel-closed">&#9998; Edit content</span><span class="panel-open">&#10005; Close content</span></button>
        @endif
        @if (! empty($section['appearance']))
          <button type="button" class="agui-btn agui-btn-sm panel-toggle panel-toggle--look js-panel-toggle" aria-expanded="false" aria-controls="look-{{ $key }}"><span class="panel-closed">&#9680; Appearance</span><span class="panel-open">&#10005; Close appearance</span></button>
        @endif
      </div>
    </div>

    @if (! empty($section['slots']) || ! empty($section['notes']) || ! empty($section['appearance']))
      <div class="agui-card-body {{ empty($section['notes']) || $isPage ? 'is-editor-only' : '' }}">
        @if (! empty($section['notes']) && ! $isPage)<div class="agui-alert agui-alert-info">{{ $section['notes'] }}</div>@endif

        @if (! empty($section['slots']))
          <details id="editor-{{ $key }}" class="js-editor js-content js-pinnable" data-pin-key="{{ $key }}" @if ($isOpen) open @endif>
            <summary>{{ $section['label'] }} content</summary>{{-- hidden: the button in the card heading opens this --}}

            <form method="POST" action="{{ $r('update', $key) }}" enctype="multipart/form-data">
              @csrf
              <input type="hidden" name="_locale" value="{{ $editLocale ?? 'en' }}">
              @foreach ($section['slots'] as $slotKey => $slot)
                @php
                  $rows = $content[$slotKey] ?? collect();
                  $first = $rows->first();
                  $input = $slot['input'] ?? 'text';
                  // On a sub-portfolio page the message form is not available.
                @endphp
                @continue($isPage && $slotKey === 'show_form')
                <div class="agui-form-group js-slot" data-search="{{ strtolower($slot['label']) }}">
                  <label class="agui-form-label">{{ $slot['label'] }}</label>
                  @isset($slot['help'])<p class="agui-form-hint">{{ $slot['help'] }}</p>@endisset

                  @if ($input === 'image')
                    @if ($first && $first->image_name)
                      <div class="agui-mb-sm"><img src="{{ asset('storage/'.$first->image_name) }}" alt="" style="max-height:70px;border:1px solid var(--ash-line);padding:4px;background:#fff;"></div>
                      <label style="display:block;font-size:.85rem;"><input type="checkbox" name="slot[{{ $slotKey }}][remove]" value="1"> Remove this image</label>
                    @endif
                    <input type="file" name="slot[{{ $slotKey }}][image]" accept="image/jpeg,image/png,image/webp,.ico" class="agui-form-control">

                  @elseif ($input === 'link')
                    <input type="text" name="slot[{{ $slotKey }}][label]" value="{{ $first->heading ?? '' }}" placeholder="Button / link label" class="agui-form-control agui-mb-sm" maxlength="200">
                    @include('admin.home_content.partials.link-picker')
                    <input type="text" name="slot[{{ $slotKey }}][url]" value="{{ $first->details ?? '' }}" placeholder="https://…  or  #contact" class="agui-form-control" maxlength="500">

                  @elseif ($input === 'switch')
                    <input type="hidden" name="slot[{{ $slotKey }}][value]" value="0">
                    <label style="display:flex;gap:.5rem;align-items:center;"><input type="checkbox" name="slot[{{ $slotKey }}][value]" value="1" @checked($first ? $first->heading !== '0' : ($slot['default'] ?? true))> Visible</label>

                  @elseif (in_array($input, ['repeater', 'linklist']))
                    @php
                      $isLinks = $input === 'linklist';
                      $cols = $isLinks ? ['heading' => 'Label (e.g. GitHub)', 'details' => 'URL (https://…, mailto:…, tel:…)'] : ($slot['cols'] ?? ['heading' => 'Text']);
                      $hasIcons = ! empty($slot['icons']);
                    @endphp
                    <div class="js-repeater" data-slot="{{ $slotKey }}">
                      <div class="js-rows">
                        @foreach ($rows as $i => $row)
                          @php $ic = $hasIcons ? \App\Support\Icons::resolve($row, $isLinks ? 'description' : 'title') : null; @endphp
                          <div class="js-row agui-card agui-mb-sm" style="padding:.75rem;">
                            @if ($hasIcons)@include('admin.home_content.partials.icon-picker', ['name' => "slot[{$slotKey}][rows][{$i}]", 'ic' => $ic, 'keep' => $i])@endif
                            @foreach ($cols as $field => $colLabel)
                              @if ($isLinks && $field === 'details')@include('admin.home_content.partials.link-picker')@endif
                              <input type="text" name="slot[{{ $slotKey }}][rows][{{ $i }}][{{ $field }}]" value="{{ $hasIcons && $field === 'heading' ? $ic['title'] : ($row->$field ?? '') }}" placeholder="{{ $colLabel }}" class="agui-form-control agui-mb-sm" maxlength="{{ $field === 'details' ? 5000 : 500 }}">
                            @endforeach
                            @if ($isLinks)<label style="display:inline-flex;gap:.4rem;align-items:center;margin-right:1rem;"><input type="checkbox" name="slot[{{ $slotKey }}][rows][{{ $i }}][active]" value="1" @checked(($row->status ?? 'active') === 'active')> Active</label>@endif
                            <button type="button" class="agui-btn agui-btn-sm agui-btn-danger js-row-remove">Remove</button>
                          </div>
                        @endforeach
                      </div>
                      <template class="js-row-tpl">
                        <div class="js-row agui-card agui-mb-sm" style="padding:.75rem;">
                          @if ($hasIcons)@include('admin.home_content.partials.icon-picker', ['name' => "slot[{$slotKey}][rows][__I__]", 'ic' => ['type' => 'none', 'value' => '', 'title' => ''], 'keep' => null])@endif
                          @foreach ($cols as $field => $colLabel)
                            @if ($isLinks && $field === 'details')@include('admin.home_content.partials.link-picker')@endif
                            <input type="text" name="slot[{{ $slotKey }}][rows][__I__][{{ $field }}]" placeholder="{{ $colLabel }}" class="agui-form-control agui-mb-sm" maxlength="{{ $field === 'details' ? 5000 : 500 }}">
                          @endforeach
                          @if ($isLinks)<label style="display:inline-flex;gap:.4rem;align-items:center;margin-right:1rem;"><input type="checkbox" name="slot[{{ $slotKey }}][rows][__I__][active]" value="1" checked> Active</label>@endif
                          <button type="button" class="agui-btn agui-btn-sm agui-btn-danger js-row-remove">Remove</button>
                        </div>
                      </template>
                      <button type="button" class="agui-btn agui-btn-sm agui-btn-outline js-row-add">+ Add {{ $isLinks ? 'button' : 'row' }}</button>
                    </div>

                  @elseif (in_array($input, ['textarea', 'body']))
                    <textarea name="slot[{{ $slotKey }}][value]" rows="{{ $input === 'body' ? 6 : 3 }}" class="agui-form-control" maxlength="20000">{{ $input === 'body' ? ($first->details ?? '') : ($first->heading ?? '') }}</textarea>

                  @elseif ($input === 'list')
                    <input type="text" name="slot[{{ $slotKey }}][value]" value="{{ $first->details ?? '' }}" class="agui-form-control" placeholder="Item one | Item two | Item three" maxlength="20000">

                  @else
                    <input type="text" name="slot[{{ $slotKey }}][value]" value="{{ $first->heading ?? '' }}" class="agui-form-control" maxlength="500">
                  @endif
                </div>
              @endforeach
              <div class="agui-btn-row agui-btn-row--left agui-mt-md"><button type="submit" class="agui-btn agui-btn-primary">Save {{ $section['label'] }}</button></div>
            </form>
          </details>
        @endif

        @if (! empty($section['appearance']))
          <details id="look-{{ $key }}" class="js-editor">
            <summary>{{ $section['label'] }} appearance</summary>{{-- hidden: opened from the card heading --}}
            @include('admin.home_content.partials.appearance', ['key' => $key, 'roles' => $section['appearance']['roles'] ?? [], 'entry' => $appearanceOf($key), 'action' => $r('appearance', $key)])
          </details>
        @endif
      </div>
    @endif
  </div>
@endforeach

@php $iconSvgs = []; foreach (array_keys(\App\Support\Icons::SET) as $n) { $iconSvgs[$n] = \App\Support\Icons::svg($n); } @endphp
<script>
(function () {
  var search = document.getElementById('sectionSearch'), empty = document.getElementById('searchEmpty');
  search.addEventListener('input', function () {
    var q = this.value.trim().toLowerCase(), any = false;
    document.querySelectorAll('.js-section').forEach(function (sec) {
      var slotHit = false, titleHit = !!q && (sec.dataset.title || '').indexOf(q) !== -1;
      // A search that matches the section itself keeps every field visible; it only narrows fields when it matches them.
      sec.querySelectorAll('.js-slot').forEach(function (s) { var hit = !q || titleHit || (s.dataset.search || '').indexOf(q) !== -1; s.hidden = q && !hit; if (hit && q && !titleHit) slotHit = true; });
      var hit = !q || titleHit || (sec.dataset.search || '').indexOf(q) !== -1 || slotHit;
      sec.hidden = !hit; if (hit) any = true;
      if (q && slotHit) { var d = sec.querySelector('details.js-editor'); if (d) d.open = true; }
    });
    empty.hidden = any;
  });
  var hash = window.location.hash.replace('#', ''), target = hash && document.getElementById('section-' + hash);
  if (target) { var ed = target.querySelector('details.js-editor'); if (ed) ed.open = true; target.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
  // The buttons in each card heading open and close that card's panels, one panel at a time. While a panel is open the
  // heading stays on screen (see admin.css), below the top bar on small screens.
  var topbar = document.querySelector('.shell-topbar');
  function stickBelowTopbar() { document.documentElement.style.setProperty('--stick-top', (topbar ? topbar.offsetHeight : 0) + 'px'); }
  stickBelowTopbar();
  window.addEventListener('resize', stickBelowTopbar);
  document.querySelectorAll('.js-panel-toggle').forEach(function (btn) {
    var d = document.getElementById(btn.getAttribute('aria-controls')), card = btn.closest('.js-section');
    function sync() { btn.classList.toggle('is-open', d.open); btn.setAttribute('aria-expanded', d.open ? 'true' : 'false'); }
    btn.addEventListener('click', function () {
      var opening = !d.open;
      if (opening) card.querySelectorAll('details.js-editor[open]').forEach(function (other) { other.open = false; });
      d.open = opening;
      sync();
      // Pressed from further down the section: bring the top of the card back into view.
      var top = topbar ? topbar.offsetHeight : 0;
      if (card.getBoundingClientRect().top < top) window.scrollBy({ top: card.getBoundingClientRect().top - top - 8 });
    });
    d.addEventListener('toggle', sync);
    sync();
  });
  @unless ($isPage)
  document.querySelectorAll('.js-pinnable').forEach(function (d) {
    d.addEventListener('toggle', function () {
      if (search.value.trim()) return;
      fetch('{{ url("admin/home-content") }}/' + d.dataset.pinKey + '/pinned', { method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }, body: 'open=' + (d.open ? '1' : '0') });
    });
  });
  @endunless
  // Icon picker: show only the control that belongs to the chosen kind, and preview built-in icons.
  var ICONS = {{ \Illuminate\Support\Js::from($iconSvgs) }};
  function syncIcon(box) {
    var type = box.querySelector('.js-icon-type').value;
    box.querySelectorAll('[data-icon-for]').forEach(function (el) { el.hidden = el.dataset.iconFor !== type; });
    box.querySelector('.js-icon-preview').innerHTML = type === 'set' ? (ICONS[box.querySelector('.js-icon-set').value] || '') : '';
  }
  document.querySelectorAll('.js-icon').forEach(syncIcon);
  document.addEventListener('change', function (e) { var box = e.target.closest('.js-icon'); if (box) syncIcon(box); });
  // Link chooser: picking from the list fills the address box right after it; typing keeps the list in step.
  function matchPick(pick) {
    var box = pick.nextElementSibling, v = box.value.trim();
    var hit = Array.prototype.filter.call(pick.options, function (o) { return o.value && (o.dataset.prefix ? v.indexOf(o.value) === 0 : v === o.value); })[0];
    pick.value = hit ? hit.value : '';
  }
  document.querySelectorAll('.js-linkpick').forEach(matchPick);
  document.addEventListener('change', function (e) {
    if (!e.target.classList.contains('js-linkpick') || !e.target.value) return;
    var box = e.target.nextElementSibling, opt = e.target.selectedOptions[0];
    if (!opt.dataset.prefix) { box.value = opt.value; return; }
    if (box.value.indexOf(opt.value) !== 0) box.value = opt.value;
    box.focus();
  });
  document.addEventListener('input', function (e) {
    var pick = e.target.previousElementSibling;
    if (pick && pick.classList && pick.classList.contains('js-linkpick')) matchPick(pick);
  });
  document.addEventListener('click', function (e) {
    if (e.target.classList.contains('js-row-remove')) e.target.closest('.js-row').remove();
    if (e.target.classList.contains('js-row-add')) {
      var wrap = e.target.closest('.js-repeater');
      wrap.querySelector('.js-rows').insertAdjacentHTML('beforeend', wrap.querySelector('.js-row-tpl').innerHTML.replace(/__I__/g, 'n' + Date.now() + Math.floor(Math.random() * 1000)));
      wrap.querySelectorAll('.js-rows .js-icon').forEach(syncIcon);
    }
  });
})();
</script>
@endsection
