@extends('layouts.site')
@section('title', $post->title.' · '.\App\Models\PlaceOption::value('company_name', config('app.name')))
@section('content')
@include('components.home_page.header_section')
<main class="site-section">
    <article class="site-wrap site-article">
        <a href="{{ route('blog.index') }}" class="site-back">&larr; All posts</a>
        <p class="site-meta">{{ ($post->published_at ?? $post->created_at)->format('j F Y') }}@foreach ($post->topics as $t) &middot; <a href="{{ route('blog.topic', $t->slug) }}">{{ $t->name }}</a>@endforeach</p>
        <h1 class="site-h2">{{ $post->title }}</h1>
        @if ($post->coverUrl())<img class="site-cover" src="{{ $post->coverUrl() }}" alt="">@endif
        <div class="site-prose site-md">{!! $post->html() !!}</div>
    </article>
</main>
@include('components.home_page.footer_section')
@endsection
