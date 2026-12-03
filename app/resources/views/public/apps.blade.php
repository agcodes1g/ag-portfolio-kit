@extends('layouts.site')
@section('title', 'Apps · '.\App\Models\PlaceOption::value('company_name', config('app.name')))
@section('content')
@include('components.home_page.header_section')
<main class="site-section">
    <div class="site-wrap">
        <h1 class="site-h2">Apps &amp; projects</h1>
        <div class="site-cards">
            @forelse ($items as $item)
                @include('public.partials.app-card', ['item' => $item])
            @empty
                <p class="site-prose">Nothing published yet.</p>
            @endforelse
        </div>
    </div>
</main>
@include('components.home_page.footer_section')
@endsection
