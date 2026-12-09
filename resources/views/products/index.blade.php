@php use App\Support\Nezamy; @endphp
<x-layouts.app title="المنتجات" tab="products">
  <x-page-hero icon="bag" title="المنتجات" sub="أسعارك وتكلفتك ومكسبك ومخزونك في كل قطعة" :stats="[
      ['label' => 'عدد المنتجات', 'value' => $products->count(), 'icon' => 'bag'],
      ['label' => 'متوسط المكسب', 'value' => $avgMargin.'%', 'icon' => 'pct'],
      ['label' => 'الأكتر مبيعاً', 'value' => $best ?: '—', 'icon' => 'star'],
      ['label' => 'قطع اتباعت', 'value' => $soldTotal, 'icon' => 'trend']]">
    <x-slot:actions><a class="btn white" href="{{ route('products.create') }}">+ منتج جديد</a></x-slot:actions>
  </x-page-hero>
  <div class="pgrid">
    @foreach ($products as $p)
      @php $g = Nezamy::gradFor($p->name); $lv = $p->level(); $L = Nezamy::LEVELS[$lv]; @endphp
      <div class="pcard">
        <div class="thumb" style="background:linear-gradient(135deg,{{ $g[0] }},{{ $g[1] }})">{{ Nezamy::initial($p->name) }}</div>
        <div class="pn">{{ $p->name }}</div><div class="pc" dir="ltr" style="text-align:right">{{ $p->code ?: '—' }}</div>
        <div class="price">{{ Nezamy::money($p->price) }}</div>
        <div class="row"><span>التكلفة</span><span>{{ Nezamy::money($p->cost) }}</span></div>
        <div class="row"><span>المكسب</span><span style="color:var(--mint);font-weight:600">{{ Nezamy::money($p->price - $p->cost) }} · {{ $p->margin() }}%</span></div>
        <div class="bar" style="margin-top:8px"><span style="width:{{ $p->margin() }}%;background:linear-gradient(270deg,#1FAA7C,#7BDDB8)"></span></div>
        <div class="row"><span>اتباع</span><span><b>{{ (int) ($sold[$p->id] ?? 0) }}</b> قطعة</span></div>
        <div class="row"><span>في المخزن</span><span style="color:{{ $L['c'] }};font-weight:700">{{ $p->stock() }} قطعة{{ $lv === 'ok' ? '' : ' · '.$L['label'] }}</span></div>
        @if ($p->sizes || $p->colors)
          <div class="sz-chips" style="margin:10px 0 0">@foreach ($p->sizes as $z)<span class="sz sm">{{ $z }}</span>@endforeach @foreach ($p->colors as $c)<span class="sz sm" title="{{ $c }}" style="background:#fff;box-shadow:inset 0 0 0 1.5px var(--line)"><i class="cdot" style="background:{{ Nezamy::colorHex($c) }};margin:0"></i></span>@endforeach</div>
        @endif
        <div class="acts"><a class="btn ghost sm" href="{{ route('products.edit', $p) }}">تعديل</a><a class="btn ghost sm" href="{{ route('stock.receive', ['product' => $p->id]) }}">+ توريد</a>
          @if (!isset($sold[$p->id]))<form method="POST" action="{{ route('products.destroy', $p) }}" class="inline" data-confirm="المنتج ده هيتحذف نهائي." data-yes="احذفي المنتج">@csrf @method('DELETE')<button class="btn danger sm">🗑</button></form>@endif</div>
      </div>
    @endforeach
    <a class="addcard" href="{{ route('products.create') }}" style="text-decoration:none"><div><span class="plus">＋</span>ضيفي منتج</div></a>
  </div>
  <div class="hint">💡 حددي لكل منتج مقاساته وألوانه وكميته، والمخزن هيتحدّث لوحده مع كل طلب. مجموعات المقاسات بتتعمل من صفحة <a href="{{ route('sizes.index') }}" style="font-weight:700">المقاسات</a>.</div>
</x-layouts.app>
