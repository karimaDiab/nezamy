@php
  use App\Support\Nezamy;
  $S = $p->sizes ?: [''];
  $C = $p->colors ?: [''];
@endphp
<div class="matrix"><table>
  @if ($p->sizes)<thead><tr>@if($p->colors)<th></th>@endif @foreach ($S as $z)<th>{{ $z }}</th>@endforeach</tr></thead>@endif
  <tbody>
  @foreach ($C as $c)
    <tr>@if ($p->colors)<th class="rl"><i class="cdot" style="background:{{ Nezamy::colorHex($c) }}"></i>{{ $c }}</th>@endif
    @foreach ($S as $z)
      @php $v = $p->variants->first(fn ($x) => $x->size === $z && $x->color === $c && ! $x->archived); @endphp
      <td>
      @if (! $v)<span class="muted">—</span>
      @elseif ($mode === 'view')
        @php $l = $p->levelOf($v); @endphp
        @php $rs = ($reserved ?? [])[$v->id] ?? 0; @endphp
        <div class="cell {{ $l }}" title="{{ $v->label() }}{{ $rs ? ' · محجوز '.$rs.' لطلبات اللينك، المتاح '.max(0, $v->stock - $rs) : '' }}">{{ $v->stock }}@if($l !== 'ok')<small>{{ $l === 'out' ? 'خلص' : 'قرّب يخلص' }}</small>@endif @if($rs)<small class="rsv">🔒 محجوز {{ $rs }}</small>@endif</div>
      @else
        <input type="number" min="0" class="qin" name="qty[{{ $v->id }}]" value="{{ old('qty.'.$v->id, $mode === 'count' ? max(0, $v->stock) : '') }}" placeholder="0"><div class="cur">{{ $mode === 'in' ? 'عندك '.$v->stock : 'كان '.$v->stock }}</div>
      @endif
      </td>
    @endforeach
    </tr>
  @endforeach
  </tbody>
</table></div>
