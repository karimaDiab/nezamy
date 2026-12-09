@php $st = \App\Support\Nezamy::PROD[$p->status]; $pr = $p->progress(); @endphp
<a class="card prod" href="{{ route('production.show', $p) }}">
  <div class="pd-top"><span class="ono">#{{ $p->number }}</span><span class="badge" style="background:{{ $st['bg'] }};color:{{ $st['c'] }}">{{ $st['label'] }}</span>@if ($p->isLate())<span class="badge" style="background:#FDE4E4;color:#E5484D">متأخر</span>@endif</div>
  <div class="pd-name">{{ $p->product->name }}</div>
  <div class="muted small">{{ $p->supplier?->name ?? 'من غير ورشة' }}{{ $p->due_on ? ' · التسليم '.$p->due_on->translatedFormat('j M') : '' }}</div>
  <div class="pbar"><i style="width:{{ $pr }}%"></i></div>
  <div class="pd-foot"><span><b>{{ $p->received() }}</b> من {{ $p->planned() }} قطعة وصلت</span><span>{{ $pr }}%</span></div>
</a>
