@php use App\Support\Nezamy; $hold = auth()->user()->brand->hold_hours; @endphp
<x-layouts.app title="الطلبات" tab="orders">
  <x-page-hero icon="box" title="الطلبات" sub="تابعي كل طلب من أول ما ييجي لحد ما يتسلّم" :stats="[
      ['label' => 'كل الطلبات', 'value' => $counts['all'], 'icon' => 'box'],
      ['label' => 'محتاجة تأكيد', 'value' => $counts['new'] ?? 0, 'icon' => 'clock'],
      ['label' => 'مع الشحن', 'value' => $counts['shipping'] ?? 0, 'icon' => 'truck'],
      ['label' => 'قيمة الطلبات المفتوحة', 'value' => Nezamy::money($openValue), 'icon' => 'wallet']]">
    <x-slot:actions>
      <div class="seg"><a href="{{ route('orders.index', ['view' => 'list', 'q' => $q ?: null]) }}" class="{{ $view === 'list' ? 'on' : '' }}">☰ قائمة</a><a href="{{ route('orders.index', ['view' => 'board', 'q' => $q ?: null]) }}" class="{{ $view === 'board' ? 'on' : '' }}">▦ لوحة</a></div>
      <a class="btn white" href="{{ route('orders.create') }}">+ طلب جديد</a>
    </x-slot:actions>
  </x-page-hero>

  <div class="filter-card">
    <form class="search {{ $q ? 'has' : '' }}" method="GET"><x-icon name="search" :stroke="2" /><input name="q" placeholder="ابحثي باسم، موبايل، رقم طلب أو بوليصة" value="{{ $q }}"><input type="hidden" name="view" value="{{ $view }}">@if($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif<a class="clr" href="{{ route('orders.index', ['view' => $view]) }}" title="مسح">✕</a></form>
    @if ($view === 'list')
      <div class="vsep"></div>
      <div class="tabs">
        @foreach (['all' => null] + Nezamy::STATUSES as $k => $s)
          <a class="tab {{ $k === 'all' ? 'all' : '' }} {{ $status === $k ? 'on' : '' }}" style="{{ $k === 'all' ? '--tb:var(--ink);--tc:#fff' : '--tb:'.$s['bg'].';--tc:'.$s['c'] }}" href="{{ route('orders.index', ['status' => $k === 'all' ? null : $k, 'q' => $q ?: null]) }}">@if($s)<span class="d" style="background:{{ $s['c'] }}"></span>@endif{{ $s['label'] ?? 'الكل' }}<span class="c">{{ $counts[$k] ?? 0 }}</span></a>
        @endforeach
      </div>
    @else
      <div class="fc-note">دوسي على أي كارت علشان تفتحي الطلب</div>
    @endif
  </div>

  @if ($view === 'board')
    <div class="board">
      @foreach (Nezamy::STATUSES as $k => $s)
        @php $os = $orders[$k] ?? collect(); @endphp
        <div class="col">
          <div class="col-head"><span class="dot" style="background:{{ $s['c'] }}"></span>{{ $s['label'] }}<span class="cnt">{{ $os->count() }}</span></div>
          @forelse ($os as $o)
            <div class="ocard" style="--c:{{ $s['c'] }}" onclick="location.href='{{ route('orders.edit', $o) }}'">
              <div class="top"><span class="ono">#{{ $o->number }} @if ($o->channel === 'link')<span class="chan" title="الطلب جه من لينك الطلب">🔗 لينك</span>@endif</span><span>{{ $o->created_at->translatedFormat('j M') }}</span></div>
              <div class="name">{{ $o->customer->name }}</div><div class="meta">{{ $o->customer->gov }} · {{ $o->pieces() }} قطعة{{ $o->courier ? ' · '.$o->courier : '' }}</div>
              <div class="amt">{{ Nezamy::money($o->total()) }}</div>
              @if ($o->nextStatuses())<div class="acts">@include('partials.next-buttons', ['order' => $o, 'stop' => true])</div>@endif
            </div>
          @empty
            <div class="none">فاضية ✨</div>
          @endforelse
        </div>
      @endforeach
    </div>
  @elseif ($orders->isEmpty())
    <div class="table-wrap"><div class="empty"><div class="e">📭</div>مفيش طلبات هنا@if(!$counts['all'])<div style="margin-top:14px"><a class="btn coral" href="{{ route('orders.create') }}">+ سجّلي أول طلب</a></div>@endif</div></div>
  @else
    <div class="table-wrap"><table><thead><tr><th>رقم</th><th>العميل</th><th>المنتجات</th><th>الإجمالي</th><th>الدفع</th><th>الشحن</th><th>الحالة</th><th>الخطوة الجاية</th><th></th></tr></thead><tbody>
      @foreach ($orders as $o)
        <tr>
          <td><div class="ono">#{{ $o->number }}</div>@if ($o->channel === 'link')<span class="chan" style="margin-top:3px" title="الطلب جه من لينك الطلب">🔗 لينك</span>@endif@php $ends = $o->holdEndsAt($hold); @endphp @if ($ends)<span class="hold {{ $ends->lt(now()->addHours(6)) ? 'soon' : '' }}" title="هيتلغي تلقائي {{ $ends->translatedFormat('l j M، g:i a') }} لو متأكدش">⏳ باقي {{ max(1, (int) ceil(now()->diffInMinutes($ends, false) / 60)) }} ساعة</span>@endif<div class="muted small">{{ $o->created_at->translatedFormat('j M') }}</div></td>
          <td><div class="who"><x-avatar :name="$o->customer->name" /><div><div>{{ $o->customer->name }}</div><div class="ph" dir="ltr" style="text-align:right">{{ $o->customer->phone }}</div></div></div></td>
          <td><div class="items-summary">{{ $o->items->map(fn ($i) => $i->product->name.($i->variant->label() !== 'مقاس واحد' ? ' ('.$i->variant->label().')' : '').($i->qty > 1 ? ' ×'.$i->qty : ''))->join('، ') }}</div></td>
          <td><b>{{ Nezamy::money($o->total()) }}</b></td>
          <td><span class="tag">{{ $o->payment ?: '—' }}</span>@if ($m = $o->moneyState())@php [$ml, $mc, $mb] = Nezamy::MONEY[$m]; @endphp<div><span class="money" style="color:{{ $mc }};background:{{ $mb }}">{{ $ml }}</span></div>@endif</td>
          <td>{{ $o->courier ?: '—' }}@if($o->tracking)<div class="muted small" dir="ltr" style="text-align:right">{{ $o->tracking }}</div>@endif</td>
          <td><x-badge :status="$o->status" /></td>
          <td><div class="row-actions">@include('partials.next-buttons', ['order' => $o])@if(!$o->nextStatuses())<span class="muted">—</span>@endif</div></td>
          <td><div class="row-actions"><a class="btn ghost sm" href="{{ route('orders.edit', $o) }}">فتح</a>
            <form method="POST" action="{{ route('orders.destroy', $o) }}" class="inline" data-confirm="الطلب ده هيتحذف نهائي.{{ in_array($o->status, Nezamy::DEDUCT) ? ' والقطع اللي اتخصمت له هترجع المخزن.' : '' }}" data-yes="احذفي الطلب">@csrf @method('DELETE')<button class="btn danger sm" title="حذف">🗑</button></form></div></td>
        </tr>
      @endforeach
    </tbody></table></div>
    {{ $orders->links('partials.pager') }}
  @endif
</x-layouts.app>
