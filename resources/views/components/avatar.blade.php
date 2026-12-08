@props(['name' => '', 'color' => null])
<span {{ $attributes->merge(['class' => 'avatar']) }} style="background:{{ $color ?: \App\Support\Nezamy::colorFor($name) }}">{{ \App\Support\Nezamy::initial($name) }}</span>
