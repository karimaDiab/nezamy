@php use App\Support\Nezamy; @endphp
<x-layouts.app title="المخزن" tab="stock">
  <x-page-hero icon="warehouse" title="المخزن" sub="كل مقاس ولون عندك منه كام قطعة، وإيه اللي محتاج يتطلب" :stats="[
      ['label' => 'قطع في المخزن', 'value' => $total, 'icon' => 'warehouse'],
      ['label' => 'قيمة المخزن', 'value' => Nezamy::money($value), 'icon' => 'wallet'],
      ['label' => 'قربت تخلص', 'value' => $low->count(), 'icon' => 'alert', 'color' => ['#E0900C', '#FFF1D6']],
      ['label' => 'خلصت', 'value' => $out->count(), 'icon' => 'xc', 'color' => ['#E5484D', '#FDE4E4']]]">
    @if ($products->isNotEmpty())
      <x-slot:actions><a class="btn ghost" href="{{ route('stock.count') }}">✎ جرد</a><a class="btn white" href="{{ route('stock.receive') }}">+ توريد بضاعة</a></x-slot:actions>
    @endif
  </x-page-hero>
  @if ($reserved)
    <div class="alert-bar" style="background:#E6EEFF;color:#1E3A8A"><div class="bubble">🔒</div><div class="grow"><b>{{ array_sum($reserved) }} قطعة محجوزة</b> لطلبات من اللينك لسه متأكدتش. مش بتتخصم من المخزن غير لما تأكدي الطلب، ولو لغيتيه بترجع متاحة.</div><a class="btn sm" href="{{ route('orders.index', ['status' => 'new']) }}">الطلبات الجديدة ←</a></div>
  @endif

  @if ($products->isEmpty())
    <div class="table-wrap"><div class="empty"><div class="e">📦</div>المخزن فاضي. ضيفي منتجاتك بمقاساتها وكمياتها الأول.<div style="margin-top:14px"><a class="btn coral" href="{{ route('products.create') }}">+ منتج جديد</a></div></div></div>
  @else
    <div class="filter-card">
      <form class="search {{ $q ? 'has' : '' }}" method="GET"><x-icon name="search" :stroke="2" /><input name="q" placeholder="ابحثي باسم المنتج أو الكود" value="{{ $q }}">@if($filter !== 'all')<input type="hidden" name="filter" value="{{ $filter }}">@endif<a class="clr" href="{{ route('stock.index') }}">✕</a></form>
      <div class="vsep"></div>
      <div class="tabs">
        @foreach ([['all', 'الكل', '--tb:var(--ink);--tc:#fff', null], ['low', 'قربت تخلص', '--tb:#FFF1D6;--tc:#B87406', '#E0900C'], ['out', 'خلصت', '--tb:#FDE4E4;--tc:#E5484D', '#E5484D']] as [$k, $l, $st, $dot])
          <a class="tab {{ $k === 'all' ? 'all' : '' }} {{ $filter === $k ? 'on' : '' }}" style="{{ $st }}" href="{{ route('stock.index', ['filter' => $k === 'all' ? null : $k, 'q' => $q ?: null]) }}">@if($dot)<span class="d" style="background:{{ $dot }}"></span>@endif{{ $l }}<span class="c">{{ $counts[$k] }}</span></a>
        @endforeach
      </div>
    </div>

    <div class="inv-grid">
      <div class="inv-list">
        @forelse ($list as $p)
          @php $g = Nezamy::gradFor($p->name); $lv = $p->level(); @endphp
          <div class="inv" style="--c:{{ Nezamy::LEVELS[$lv]['c'] }}">
            <div>
              <div class="inv-head"><div class="thumb" style="background:linear-gradient(135deg,{{ $g[0] }},{{ $g[1] }})">{{ Nezamy::initial($p->name) }}</div><div style="min-width:0"><div class="pn">{{ $p->name }}</div><div class="pc" dir="ltr" style="text-align:right">{{ $p->code ?: '—' }}</div></div></div>
              <div class="inv-tot"><div class="v">{{ $p->stock() }} <small>قطعة</small></div><span class="badge" style="background:{{ Nezamy::LEVELS[$lv]['bg'] }};color:{{ Nezamy::LEVELS[$lv]['c'] }}">{{ Nezamy::LEVELS[$lv]['label'] }}</span></div>
              <div class="acts"><a class="btn ghost sm" href="{{ route('stock.receive', ['product' => $p->id]) }}">+ توريد</a><a class="btn ghost sm" href="{{ route('stock.count', ['product' => $p->id]) }}">✎ جرد</a></div>
            </div>
            @include('stock.matrix', ['p' => $p, 'mode' => 'view', 'reserved' => $reserved])
          </div>
        @empty
          <div class="table-wrap"><div class="empty"><div class="e">{{ $filter === 'all' ? '🔍' : '👌' }}</div>{{ $filter === 'all' ? 'مفيش منتجات بالاسم ده' : 'مفيش منتجات هنا' }}</div></div>
        @endforelse
      </div>
      <div class="pf-col">
        <div class="card"><h3>🔔 محتاج يتطلب <span class="tag" style="margin-inline-start:auto">{{ $need->count() }}</span></h3>
          @forelse ($need->take(7) as ['p' => $p, 'v' => $v])
            @php $L = Nezamy::LEVELS[$p->levelOf($v)]; @endphp
            <a class="mv click" href="{{ route('stock.receive', ['product' => $p->id]) }}" style="text-decoration:none"><div class="mi" style="background:{{ $L['bg'] }};color:{{ $L['c'] }}">@if($v->color)<i class="cdot" style="background:{{ Nezamy::colorHex($v->color) }};margin:0;width:14px;height:14px"></i>@else ! @endif</div><div style="min-width:0"><div class="t">{{ $p->name }}</div><div class="s">{{ $v->label() }}</div></div><span class="q" style="color:{{ $L['c'] }}">{{ $v->stock <= 0 ? 'خلص' : 'فاضل '.$v->stock }}</span></a>
          @empty
            <div class="muted small">كل المقاسات متوفرة 👌</div>
          @endforelse
          @if ($need->count() > 7)<div class="muted small" style="margin-top:8px">و{{ $need->count() - 7 }} كمان…</div>@endif
        </div>
        <div class="card"><h3>🧾 آخر حركات المخزن</h3>
          @forelse ($moves as $mv)
            @php $t = Nezamy::MOVES[$mv->type] ?? Nezamy::MOVES['adjust']; @endphp
            <div class="mv"><div class="mi" style="background:{{ $t['bg'] }};color:{{ $t['c'] }}">{{ $t['i'] }}</div><div style="min-width:0"><div class="t">{{ $t['label'] }} · {{ $mv->variant?->product?->name ?? 'منتج محذوف' }}</div><div class="s">{{ $mv->variant?->label() }}{{ $mv->note ? ' · '.$mv->note : '' }} · {{ $mv->created_at->translatedFormat('j M') }}</div></div><span class="q" style="color:{{ $mv->qty > 0 ? 'var(--mint)' : 'var(--red)' }}">{{ $mv->qty > 0 ? '+' : '' }}{{ $mv->qty }}</span></div>
          @empty
            <div class="muted small">لسه مفيش حركات</div>
          @endforelse
        </div>
      </div>
    </div>
    <div class="hint">💡 القطع بتتخصم من المخزن أول ما الطلب يبقى "اتأكد"، وبترجع لوحدها لو الطلب اتلغى أو رجع مرتجع. البضاعة الجديدة سجّليها من "توريد"، ولو عدّيتي الرفوف ولقيتي فرق سجّليه من "جرد".</div>
  @endif
</x-layouts.app>
