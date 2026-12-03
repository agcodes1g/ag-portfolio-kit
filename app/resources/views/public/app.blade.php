@extends('layouts.site')
@section('title', $item->title.' · '.\App\Models\PlaceOption::value('company_name', config('app.name')))
@section('content')
@include('components.home_page.header_section')
<main class="site-section">
    <div class="site-wrap site-article">
        <a href="{{ route('apps.index') }}" class="site-back">&larr; All apps</a>
        <h1 class="site-h2">{{ $item->title }}</h1>
        @if ($item->summary)<p class="site-lead">{{ $item->summary }}</p>@endif
        @if ($item->linkUrl())
            <p><a class="site-btn" href="{{ $item->linkUrl() }}" target="_blank" rel="noopener noreferrer">{{ $item->url_label ?: 'Visit' }} &nearr;</a></p>
        @endif
        @if ($item->images->isNotEmpty())
            <div class="site-gallery">
                @foreach ($item->images as $img)
                    <a href="{{ $img->url() }}" target="_blank" rel="noopener"><img src="{{ $img->url() }}" alt="{{ $img->alt ?: $item->title }}" loading="lazy"></a>
                @endforeach
            </div>
        @endif
        @if ($item->body)
            <div class="site-prose site-md">{!! \Illuminate\Support\Str::markdown($item->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
        @endif
    </div>
</main>
@include('components.home_page.footer_section')
@endsection
