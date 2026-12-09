@php $max = max(1, ...array_values($rows ?: [0])); @endphp
@forelse ($rows as $label => $v)
  <div class="barrow"><span class="lbl">{{ $label }}</span><div class="bar"><span style="width:{{ $v / $max * 100 }}%;background:{{ $color }}"></span></div><span class="muted">{{ $v }}</span></div>
@empty
  <div class="muted small">لسه مفيش بيانات</div>
@endforelse
