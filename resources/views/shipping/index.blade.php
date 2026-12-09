@php use App\Support\Nezamy; @endphp
<x-layouts.app title="الشحن والتحصيل" tab="shipping">
  <x-page-hero icon="truck" title="الشحن والتحصيل" sub="تابعي الطلبات اللي في الطريق، والفلوس اللي لسه مع شركات الشحن" :stats="[
      ['label' => 'في الطريق', 'value' => $transit->count(), 'icon' => 'truck'],
      ['label' => 'فلوس مع شركات الشحن', 'value' => Nezamy::money($atCourierAmount), 'icon' => 'wallet'],
      ['label' => 'تحويلات مستنية تأكيد', 'value' => Nezamy::money($awaitingAmount), 'icon' => 'clock'],
      ['label' => 'اتحصّل الشهر ده', 'value' => Nezamy::money($month), 'icon' => 'trend']]">
    <x-slot:actions>
      @if ($ready->isNotEmpty())<a class="btn white" href="{{ route('orders.print') }}" target="_blank">🖨 اطبعي بوالص الجاهز ({{ $ready->count() }})</a>@endif
    </x-slot:actions>
  </x-page-hero>

  <div class="section-title">شركات الشحن</div>
  @if ($couriers->isEmpty())
    <div class="card empty" style="margin-bottom:18px"><div class="e">🚚</div>لسه مفيش طلبات اتشحنت. لما تحوّلي طلب لـ"مع الشحن" هتختاري الشركة وهتظهر هنا.</div>
  @else
    <div class="courier-grid">
      @foreach ($couriers as $c)
        <div class="card courier">
          <div class="c-head"><div class="bubble">🚚</div><b>{{ $c['name'] }}</b>@if ($c['rate'] !== null)<span class="tag" title="نسبة التسليم من الطلبات اللي اتقفلت">تسليم {{ $c['rate'] }}%</span>@endif</div>
          <div class="c-stats"><div><span>{{ $c['transit'] }}</span>في الطريق</div><div><span>{{ $c['due'] }}</span>اتسلّم ومتحاسبش</div><div><span>{{ $c['returned'] }}</span>مرتجع</div></div>
          <div class="c-due"><div><div class="muted small">ليكي عندهم</div><b>{{ Nezamy::money($c['dueAmount']) }}</b></div>
            @if ($c['due'])<a class="btn coral sm" href="{{ route('shipping.settle', $c['name']) }}">تسوية ←</a>@else<span class="muted small">مفيش حساب مفتوح ✓</span>@endif</div>
        </div>
      @endforeach
    </div>
  @endif

  <div class="grid2">
    <div class="card"><h3>📦 جاهزة للشحن <span class="muted small">({{ $ready->count() }})</span></h3>
      @forelse ($ready as $o)
        <div class="ship-row"><div class="grow"><a class="ono" href="{{ route('orders.edit', $o) }}">#{{ $o->number }}</a> {{ $o->customer->name }}<div class="muted small">{{ $o->customer->gov }} · {{ $o->pieces() }} قطعة · {{ $o->isCod() ? 'تحصيل '.Nezamy::money($o->total()) : 'مدفوع' }}</div></div>
          <div class="row-actions">@include('partials.next-buttons', ['order' => $o])</div></div>
      @empty
        <div class="none">مفيش طلبات متجهزة دلوقتي ✨</div>
      @endforelse
    </div>
    <div class="card"><h3>💳 تحويلات مستنية تأكيد <span class="muted small">({{ $awaiting->count() }})</span></h3>
      <div class="muted small" style="margin:-6px 0 10px">طلبات مدفوعة مقدم (فودافون كاش، إنستاباي، تحويل). أكّدي لما الفلوس توصل.</div>
      @forelse ($awaiting as $o)
        <div class="ship-row"><div class="grow"><a class="ono" href="{{ route('orders.edit', $o) }}">#{{ $o->number }}</a> {{ $o->customer->name }}<div class="muted small">{{ $o->payment }} · <b>{{ Nezamy::money($o->total()) }}</b></div></div>
          <form method="POST" action="{{ route('orders.paid', $o) }}" class="inline">@csrf @method('PATCH')<button class="btn sm tint" style="--c:var(--mint)">الفلوس وصلت ✓</button></form></div>
      @empty
        <div class="none">كل التحويلات وصلت ✓</div>
      @endforelse
    </div>
  </div>

  <div class="section-title">آخر التسويات</div>
  @if ($settlements->isEmpty())
    <div class="table-wrap"><div class="empty"><div class="e">🧾</div>لسه مفيش تسويات. لما شركة الشحن تحوّلك فلوس، دوسي "تسوية" على كارت الشركة.</div></div>
  @else
    <div class="table-wrap"><table><thead><tr><th>التاريخ</th><th>الشركة</th><th>الطلبات</th><th>المفروض</th><th>اللي وصل</th><th>الخصم</th><th>ملاحظة</th><th></th></tr></thead><tbody>
      @foreach ($settlements as $s)
        <tr><td>{{ $s->created_at->translatedFormat('j M Y') }}<div class="muted small">{{ $s->user?->name }}</div></td><td><b>{{ $s->courier }}</b></td><td>{{ $s->orders_count }}</td>
          <td>{{ Nezamy::money($s->expected) }}</td><td><b style="color:var(--mint)">{{ Nezamy::money($s->received) }}</b></td>
          <td>@if ($s->fees() > 0)<span style="color:var(--red)">{{ Nezamy::money($s->fees()) }}</span>@else — @endif</td><td class="muted small">{{ $s->note ?: '—' }}</td>
          <td><form method="POST" action="{{ route('shipping.settlements.destroy', $s) }}" class="inline" data-confirm="التسوية دي هتتلغي والطلبات هترجع &quot;مع شركة الشحن&quot;." data-yes="إلغاء التسوية">@csrf @method('DELETE')<button class="btn danger sm" title="إلغاء">↺ إلغاء</button></form></td></tr>
      @endforeach
    </tbody></table></div>
  @endif
</x-layouts.app>
