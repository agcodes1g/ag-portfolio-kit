@extends('layouts.site')
@section('title', 'Blog · '.\App\Models\PlaceOption::value('company_name', config('app.name')))
@section('content')
@include('components.home_page.header_section')
<main class="site-section">
    <div class="site-wrap">
        <h1 class="site-h2">{{ $current ? 'Topic: '.$current->name : 'Blog' }}</h1>
        @if ($topics->isNotEmpty())
            <p class="site-topics">
                <a href="{{ route('blog.index') }}" class="{{ ! $current ? 'is-on' : '' }}">All</a>
                @foreach ($topics as $t)<a href="{{ route('blog.topic', $t->slug) }}" class="{{ $current?->id === $t->id ? 'is-on' : '' }}">{{ $t->name }}</a>@endforeach
            </p>
        @endif
        <div class="site-cards">
            @forelse ($posts as $post)
                @include('public.partials.post-card', ['post' => $post])
            @empty
                <p class="site-prose">No posts yet.</p>
            @endforelse
        </div>
        <div class="site-pager">{{ $posts->links() }}</div>
    </div>
</main>
@include('components.home_page.footer_section')
@endsection
