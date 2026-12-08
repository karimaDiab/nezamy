@props(['stats' => []])
@php $KCOL = [['#FF6B4A','#FFE7E0'],['#8B5CF6','#F0EAFF'],['#1FAA7C','#DDF5EC'],['#3D7BF5','#E6EEFF']]; @endphp
@if (count($stats))
<div class="kpis">
  @foreach ($stats as $i => $st)
    @php [$c, $bg] = $st['color'] ?? $KCOL[$i % 4]; @endphp
    <div class="kpi"><div class="bub" style="background:{{ $bg }};color:{{ $c }}"><x-icon :name="$st['icon'] ?? 'box'" :stroke="1.9" /></div>
      <div><div class="l">{{ $st['label'] }}</div><div class="v">{{ $st['value'] }}</div></div></div>
  @endforeach
</div>
@endif
