@extends('layouts.site')
@section('title', $page->title)
@section('content')
    @if (! empty($preview))
        <div style="position:sticky;top:0;z-index:100;background:#b45309;color:#fff;text-align:center;padding:.5rem 1rem;font:600 14px system-ui,sans-serif;">Preview: only you can see this ({{ $page->status === 'published' ? 'expired' : 'draft' }}). Set the page to Published to share it.</div>
    @endif
    {{-- Every section view reads from $src (PageSource): this page never touches the main home page's content. --}}
    @foreach ($src->sections() as $key => $section)
        @if (! empty($section['view']) && $src->active($key))
            @include($section['view'])
        @endif
    @endforeach
@endsection
