@extends('layouts.admin')
@section('title', 'Manual')
@section('content')
<div class="agui-page-header"><div><h1>Manual</h1><p class="agui-breadcrumb">How every part of your portfolio works.</p></div></div>

<div class="agui-card man-searchbar"><div class="agui-card-body">
    <input type="search" id="manSearch" class="agui-form-control" placeholder="Search the manual: password, video, blocked, publish…" autocomplete="off" aria-label="Search the manual">
    <p class="agui-form-hint" id="manStatus" role="status" style="margin:.4rem 0 0" hidden></p>
</div></div>

<div class="man-layout">
    <nav class="agui-card man-toc" aria-label="Table of contents">
        <details id="manToc" open>
            <summary>Contents</summary>
            @foreach ($groups as $group => $topics)
                <div class="man-toc-group">
                    <p>{{ $group }}</p>
                    @foreach ($topics as $anchor => $topic)<a href="#{{ $anchor }}" data-toc="{{ $anchor }}">{{ $topic['title'] }}</a>@endforeach
                </div>
            @endforeach
            <div class="man-toc-group">
                <p>Field by field reference</p>
                @foreach ($sections as $anchor => $section)<a href="#{{ $anchor }}" data-toc="{{ $anchor }}">{{ $section['title'] }}</a>@endforeach
            </div>
        </details>
    </nav>

    <div class="man-body" id="manBody">
        @foreach ($groups as $group => $topics)
            @foreach ($topics as $anchor => $topic)
                <article class="agui-card man-topic" id="{{ $anchor }}" data-keywords="{{ $topic['keywords'] }}">
                    <div class="agui-card-body">
                        <div class="man-head">
                            <div><small class="muted">{{ $group }}</small><h2>{{ $topic['title'] }}</h2></div>
                            @if ($topic['screen'])<a class="agui-btn agui-btn-sm agui-btn-outline" href="{{ route($topic['screen']) }}">Open this screen &rarr;</a>@endif
                        </div>
                        {!! $topic['html'] !!}
                    </div>
                </article>
            @endforeach
        @endforeach

        @foreach ($sections as $anchor => $section)
            <article class="agui-card man-topic" id="{{ $anchor }}" data-keywords="field reference home page">
                <div class="agui-card-body">
                    <div class="man-head">
                        <div><small class="muted">Field by field reference</small><h2>{{ $section['title'] }}</h2></div>
                        <a class="agui-btn agui-btn-sm agui-btn-outline" href="{{ route('admin.home_content.index') }}#{{ $section['key'] }}">Edit this section &rarr;</a>
                    </div>
                    <p>{{ $section['blurb'] }}</p>
                    @if ($section['tip'])<p><strong>Tip:</strong> {{ $section['tip'] }}</p>@endif
                    <p class="muted">
                        {{ $section['toggleable'] ? 'Can be switched on or off.' : 'Always shown.' }}
                        {{ $section['onPages'] ? 'Also available on sub-portfolio pages.' : 'Home page only.' }}
                        @if ($section['variants'])Layouts: {{ implode(', ', $section['variants']) }}.@endif
                        @if ($section['appearance'])Has its own Appearance settings.@endif
                    </p>
                    @if ($section['fields'])
                        <div class="man-table"><table>
                            <thead><tr><th>Field</th><th>Notes</th></tr></thead>
                            <tbody>
                                @foreach ($section['fields'] as $field)
                                    <tr><td>{{ $field['label'] }}</td><td>{{ $field['help'] ?? ($field['cols'] ?? null ? 'Rows with: '.implode(', ', $field['cols']) : '') }}</td></tr>
                                @endforeach
                            </tbody>
                        </table></div>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
</div>
<script src="{{ asset('js/manual.js') }}?v={{ filemtime(public_path('js/manual.js')) }}" defer></script>
@endsection
