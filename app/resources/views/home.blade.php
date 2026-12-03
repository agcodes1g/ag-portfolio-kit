@extends('layouts.site')

{{-- Sections, order, labels and slots live in config/home_sections.php. This only walks that list and
     renders each section the admin left switched on. An "off" section's view is never included.
     Section views read content through $src (HomeSource here, PageSource on a sub-portfolio page). --}}
@section('content')
    @php $src = app(\App\Support\HomeSource::class); @endphp
    @foreach ($src->sections() as $key => $section)
        @if (! empty($section['view']) && $src->active($key))
            @include($section['view'])
        @endif
    @endforeach
@endsection
