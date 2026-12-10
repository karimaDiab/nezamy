@php use App\Support\Nezamy; @endphp
<x-layouts.app title="الرئيسية" tab="dashboard">
@if ($welcome)
  <div class="welcome"><div class="big-e">🌸</div><h2>أهلاً بيكي في نظامك</h2>
    <p>ابدئي بإضافة منتجاتك، وبعدين سجّلي أول طلب.<br>أو حمّلي بيانات تجريبية علشان تشوفي النظام شغال إزاي.</p>
    <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:18px">
      <a class="btn coral" href="{{ route('products.create') }}">+ أول منتج</a>
      @if (auth()->user()->isOwner())
        <form method="POST" action="{{ route('settings.demo') }}" class="inline">@csrf<button class="btn ghost">✨ بيانات تجريبية</button></form>
      @endif
    </div></div>
@else
  @php
    $h = now()->hour;
    $step = fn ($s, $cls = '') => '<a class="step '.$cls.'" style="--c:'.Nezamy::STATUSES[$s]['c'].';text-decoration:none" href="'.route('orders.index', ['status' => $s]).'"><div class="n">'.($counts[$s] ?? 0).'</div><div class="l">'.Nezamy::STATUSES[$s]['label'].'</div></a>';
    $ring = $retRate > 20 ? 'var(--red)' : ($retRate > 10 ? 'var(--sun)' : 'var(--mint)');
  @endphp
  <div class="hero"><div class="hero-top"><div><h2>{{ $h < 12 ? 'صباح الخير' : 'مساء الخير' }}، {{ explode(' ', auth()->user()->name)[0] }}</h2><div class="date">{{ now()->translatedFormat('l j F') }}</div></div>
    <div class="grow"></div><button type="button" class="btn ghost" style="background:rgba(255,255,255,.12);color:#fff;box-shadow:inset 0 0 0 1.5px rgba(255,255,255,.25)" data-copy="{{ route('shop.show', auth()->user()->brand) }}" data-copy-msg="لينك الطلب اتنسخ ✓ ابعتيه للعميلات">🔗 لينك الطلب</button><a class="btn white" href="{{ route('orders.create') }}">+ طلب جديد</a></div></div>
  <x-kpis :stats="[['label' => 'طلبات النهارده', 'value' => $today, 'icon' => 'cal'], ['label' => 'مبيعات اتسلّمت', 'value' => Nezamy::money($sales), 'icon' => 'wallet'], ['label' => 'صافي ربح الشهر ده', 'value' => Nezamy::money($profit), 'icon' => 'trend']]" />
  <div class="section-title">رحلة الطلبات (دوسي على أي مرحلة)</div>
  <div class="pipeline">
    @foreach (Nezamy::FLOW as $i => $s){!! ($i ? '<div class="arrow">←</div>' : '').$step($s) !!}@endforeach
    <div class="sep"></div>{!! $step('returned', 'mini') !!}<div class="arrow"></div>{!! $step('cancelled', 'mini') !!}
  </div>
  @if ($need->isNotEmpty())
    <div class="alert-bar"><div class="bubble">🔔</div><div class="grow"><b>مقاسات محتاجة تتطلب ({{ $need->count() }})</b><br>{{ $need->take(3)->map(fn ($x) => $x['p']->name.' ('.$x['v']->label().': '.($x['v']->stock <= 0 ? 'خلص' : 'فاضل '.$x['v']->stock).')')->implode('، ') }}{{ $need->count() > 3 ? ' وغيرهم' : '' }}</div><a class="btn sm" href="{{ route('stock.index') }}">افتحي المخزن ←</a></div>
  @endif
  <div class="grid3">
    <a class="card mini-card" href="{{ route('shipping.index') }}" style="text-decoration:none;color:inherit"><div class="bubble" style="background:#FFE7E0">🚚</div><div><div class="l">فلوس اتسلّمت ولسه مع شركات الشحن</div><div class="v">{{ Nezamy::money($withCourier) }}</div><div class="muted small">و{{ Nezamy::money($transitCod) }} في {{ Nezamy::count($shippingCount, 'طلب', 'طلبات') }} لسه في الطريق</div></div></a>
    <div class="card mini-card"><div class="ring" style="background:conic-gradient({{ $ring }} {{ $retRate * 3.6 }}deg,var(--soft) 0)"><span>{{ $retRate }}%</span></div><div><div class="l">نسبة المرتجعات</div><div class="v" style="font-size:18px">{{ $returnedCount }} من {{ $closed }}</div><div class="muted small">طلب اتقفل</div></div></div>
    <div class="card mini-card"><div class="bubble" style="background:#F0EAFF">💜</div><div><div class="l">العملاء</div><div class="v">{{ $customers }}</div><div class="muted small">{{ $repeat }} رجعوا اشتروا تاني</div></div></div>
  </div>
  <div class="grid3">
    <div class="card"><h3>🔥 الأكتر مبيعاً</h3>@include('partials.bars', ['rows' => $topProducts, 'color' => 'linear-gradient(270deg,#FF6B4A,#FFB36B)'])</div>
    <div class="card"><h3>📣 الطلبات جاية منين</h3>@include('partials.bars', ['rows' => $bySource, 'color' => 'linear-gradient(270deg,#8B5CF6,#C4A8FF)'])</div>
    <div class="card"><h3>📍 أكتر المحافظات</h3>@include('partials.bars', ['rows' => $byGov, 'color' => 'linear-gradient(270deg,#1FAA7C,#7BDDB8)'])</div>
  </div>
@endif
</x-layouts.app>
