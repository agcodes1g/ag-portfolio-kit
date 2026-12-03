@props(['icon'])
{{-- Expects the array from App\Support\Icons::resolve(). Icons are decoration: the text beside them carries the meaning. --}}
@if ($icon['type'] === 'set')<span class="site-icon-wrap" aria-hidden="true">{!! \App\Support\Icons::svg($icon['value']) !!}</span>
@elseif ($icon['type'] === 'emoji')<span class="site-icon-wrap" aria-hidden="true">{{ $icon['value'] }}</span>
@elseif ($icon['type'] === 'image')<span class="site-icon-wrap" aria-hidden="true"><img class="site-icon-img" src="{{ asset('storage/'.$icon['value']) }}" alt="" width="28" height="28" loading="lazy"></span>
@endif
