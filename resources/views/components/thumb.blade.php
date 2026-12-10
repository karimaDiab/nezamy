@props(['product', 'class' => 'thumb'])
@php use App\Support\Nezamy; @endphp
@if ($url = $product->imageUrl())
  <div {{ $attributes->merge(['class' => $class.' has-img']) }}><img src="{{ $url }}" alt="{{ $product->name }}" loading="lazy">{{ $slot }}</div>
@else
  @php $g = Nezamy::gradFor($product->name); @endphp
  <div {{ $attributes->merge(['class' => $class]) }} style="background:linear-gradient(135deg,{{ $g[0] }},{{ $g[1] }})">{{ Nezamy::initial($product->name) }}{{ $slot }}</div>
@endif
