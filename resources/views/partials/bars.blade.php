@php $max = max(1, ...array_values($rows ?: [0])); $money = $money ?? false; @endphp
@forelse ($rows as $label => $v)
  <div class="barrow {{ $money ? 'wide' : '' }}" title="{{ $label }}: {{ $money ? \App\Support\Nezamy::money($v) : $v }}"><span class="lbl">{{ $label }}</span><div class="bar"><span style="width:{{ $v / $max * 100 }}%;background:{{ $color }}"></span></div><span class="muted">{{ $money ? \App\Support\Nezamy::money($v) : $v }}</span></div>
@empty
  <div class="muted small">لسه مفيش بيانات</div>
@endforelse
