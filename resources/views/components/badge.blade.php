@props(['status'])
@php $s = \App\Support\Nezamy::STATUSES[$status]; @endphp
<span class="badge" style="background:{{ $s['bg'] }};color:{{ $s['c'] }}">{{ $s['label'] }}</span>
