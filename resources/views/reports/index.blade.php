@php
  use App\Support\Nezamy; use App\Services\ReportService as R;
  $pv = $r['prev'];
  $dl = fn ($a, $b) => R::delta($a, $b);
  $chip = function ($d, $goodUp = true) { if ($d === null) return ''; $good = $goodUp ? $d >= 0 : $d <= 0; return '<span class="delta '.($good ? 'up' : 'down').'">'.($d > 0 ? '↑' : ($d < 0 ? '↓' : '')).abs($d).'%</span>'; };
  $max = max(1, collect($r['series'])->max('v'));
  $n = count($r['series']); $every = max(1, (int) ceil($n / 6));
  $q = $p === 'custom' ? ['p' => 'custom', 'from' => $a->toDateString(), 'to' => $b->toDateString()] : ['p' => $p];
@endphp
<x-layouts.app title="التقارير" tab="reports">
  <x-page-hero icon="trend" title="التقارير" :sub="'من '.$a->translatedFormat('j F Y').' لـ '.$b->translatedFormat('j F Y').' · المبيعات بتتحسب بيوم التسليم'" :stats="[]">
    <x-slot:actions><a class="btn white" href="{{ route('reports.export', $q) }}">⬇ الطلبات (إكسل)</a></x-slot:actions>
  </x-page-hero>

  <div class="filter-card rep-filter">
    <div class="seg">@foreach (R::PERIODS as $k => $l)@if ($k !== 'custom')<a class="{{ $p === $k ? 'on' : '' }}" href="{{ route('reports.index', ['p' => $k]) }}">{{ $l }}</a>@endif @endforeach</div>
    <div class="vsep"></div>
    <form method="GET" class="range {{ $p === 'custom' ? 'on' : '' }}"><input type="hidden" name="p" value="custom">
      <label>من<input type="date" name="from" value="{{ $a->toDateString() }}" max="{{ today()->toDateString() }}"></label>
      <label>لـ<input type="date" name="to" value="{{ $b->toDateString() }}" max="{{ today()->toDateString() }}"></label>
      <button class="btn sm">اعرضي</button></form>
  </div>

  <div class="kpis rep-kpis">
    <div class="kpi hero-kpi {{ $r['net'] < 0 ? 'neg' : '' }}"><div class="l">صافي الربح</div><div class="v">{{ Nezamy::money($r['net']) }}</div>{!! $chip($dl($r['net'], $pv['net'])) !!}<div class="s">{{ $r['revenue'] > 0 ? 'هامش '.$r['margin'].'% من المبيعات' : 'مفيش مبيعات اتسلّمت في الفترة دي' }}</div></div>
    <div class="kpi"><div class="l">مبيعات اتسلّمت</div><div class="v">{{ Nezamy::money($r['revenue']) }}</div>{!! $chip($dl($r['revenue'], $pv['revenue'])) !!}</div>
    <div class="kpi"><div class="l">طلبات اتسلّمت</div><div class="v">{{ $r['count'] }} <small>· {{ $r['pieces'] }} قطعة</small></div>{!! $chip($dl($r['count'], $pv['count'])) !!}</div>
    <div class="kpi"><div class="l">متوسط الطلب</div><div class="v">{{ Nezamy::money(round($r['aov'])) }}</div>{!! $chip($dl($r['aov'], $pv['aov'])) !!}</div>
  </div>
  <div class="muted small" style="margin:-8px 0 18px">الأسهم مقارنة بنفس المدة اللي قبلها مباشرة</div>

  <div class="card" style="margin-bottom:18px">
    <h3>📈 المبيعات اللي اتسلّمت {{ $r['monthly'] ? 'كل شهر' : 'كل يوم' }}</h3>
    @if ($r['revenue'] <= 0)
      <div class="none">مفيش مبيعات اتسلّمت في الفترة دي</div>
    @else
      <div class="vchart" role="img" aria-label="المبيعات اللي اتسلّمت على مدار الفترة، أعلى قيمة {{ Nezamy::money($max) }}">
        <div class="vc-axis"><span>{{ Nezamy::money($max) }}</span><span>0</span></div>
        <div class="vc-plot">
          @foreach ($r['series'] as $i => $s)
            <div class="vc" tabindex="0"><i style="height:{{ $s['v'] > 0 ? max(2, $s['v'] / $max * 100) : 0 }}%"></i>
              <em>{{ $s['label'] }}<b>{{ Nezamy::money($s['v']) }}</b>{{ $s['n'] }} طلب</em>
              <small>{{ $i % $every === 0 ? $s['label'] : '' }}</small></div>
          @endforeach
        </div>
      </div>
      <details class="vc-table"><summary>عرض الأرقام كجدول</summary>
        <table><thead><tr><th>{{ $r['monthly'] ? 'الشهر' : 'اليوم' }}</th><th>طلبات</th><th>مبيعات</th></tr></thead><tbody>
          @foreach ($r['series'] as $s)@if ($s['n'])<tr><td>{{ $s['label'] }}</td><td>{{ $s['n'] }}</td><td>{{ Nezamy::money($s['v']) }}</td></tr>@endif @endforeach
        </tbody></table></details>
    @endif
  </div>

  <div class="grid2">
    <div class="card"><h3>🧮 المكسب والخسارة</h3>
      <div class="pl">
        <div class="pl-row"><span>المبيعات اللي اتسلّمت (بعد الخصم)</span><b>{{ Nezamy::money($r['revenue']) }}</b></div>
        <div class="pl-row minus"><span>تكلفة القطع اللي اتباعت</span><b>− {{ Nezamy::money($r['cogs']) }}</b></div>
        <div class="pl-row sub"><span>مجمل الربح</span><b>{{ Nezamy::money($r['gross']) }}</b></div>
        <div class="pl-row minus"><span>اللي شركات الشحن خصمته في التسويات</span><b>− {{ Nezamy::money($r['fees']) }}</b></div>
        <div class="pl-row minus"><span>المصروفات <a href="{{ route('expenses.index') }}" class="small">(تفاصيل)</a></span><b>− {{ Nezamy::money($r['exp']) }}</b></div>
        <div class="pl-row total {{ $r['net'] < 0 ? 'neg' : '' }}"><span>صافي الربح</span><b>{{ Nezamy::money($r['net']) }}</b></div>
      </div>
      <div class="muted small" style="margin-top:10px">مصاريف الشحن اللي العميلة بتدفعها مش داخلة في المبيعات لأنها بتروح لشركة الشحن. والمشتريات والتصنيع داخلين في "تكلفة القطع" أول ما القطعة تتباع.</div>
    </div>
    <div class="card"><h3>💵 الفلوس اللي دخلت وخرجت فعلاً</h3>
      <div class="pl">
        <div class="pl-row"><span>دخل (تسويات شركات الشحن + تحويلات وصلت)</span><b style="color:var(--mint)">{{ Nezamy::money($r['cashIn']) }}</b></div>
        <div class="pl-row minus"><span>خرج (مصروفات + دفعات للموردين)</span><b>− {{ Nezamy::money($r['cashOut']) }}</b></div>
        <div class="pl-row total {{ $r['cashIn'] - $r['cashOut'] < 0 ? 'neg' : '' }}"><span>الفرق</span><b>{{ Nezamy::money($r['cashIn'] - $r['cashOut']) }}</b></div>
      </div>
      <div class="mini-stats">
        <div><b>{{ $r['created'] }}</b>طلب جديد</div>
        <div><b>{{ $r['cancelled'] }}</b>اتلغى</div>
        <div><b>{{ $r['returnedCount'] }}</b>مرتجع</div>
        <div><b style="color:{{ $r['retRate'] > 20 ? 'var(--red)' : 'inherit' }}">{{ $r['retRate'] }}%</b>نسبة المرتجع</div>
      </div>
    </div>
  </div>

  <div class="section-title">🔥 المنتجات اللي اتباعت</div>
  <div class="table-wrap" style="margin-bottom:22px">
    @if (! $r['products'])
      <div class="empty"><div class="e">🛍</div>مفيش مبيعات في الفترة دي</div>
    @else
      <table><thead><tr><th>المنتج</th><th>القطع</th><th>المبيعات</th><th>الربح</th><th>الهامش</th></tr></thead><tbody>
        @foreach ($r['products'] as $name => $x)
          <tr><td><b>{{ $name }}</b></td><td>{{ $x['qty'] }}</td><td>{{ Nezamy::money($x['rev']) }}</td><td style="color:var(--mint)"><b>{{ Nezamy::money($x['profit']) }}</b></td><td>{{ $x['rev'] ? round($x['profit'] / $x['rev'] * 100) : 0 }}%</td></tr>
        @endforeach
      </tbody></table>
    @endif
  </div>

  <div class="grid3">
    <div class="card"><h3>🧾 المصروفات حسب البند</h3>@include('partials.bars', ['rows' => $r['byCat'], 'money' => true, 'color' => 'linear-gradient(270deg,#E0900C,#FFD27A)'])</div>
    <div class="card"><h3>📣 الطلبات الجديدة جاية منين</h3>@include('partials.bars', ['rows' => $r['bySource'], 'color' => 'linear-gradient(270deg,#8B5CF6,#C4A8FF)'])</div>
    <div class="card"><h3>📍 اتسلّم فين</h3>@include('partials.bars', ['rows' => $r['byGov'], 'color' => 'linear-gradient(270deg,#1FAA7C,#7BDDB8)'])</div>
  </div>
  @if ($r['retByProduct'])
    <div class="grid3"><div class="card"><h3>↩ أكتر منتجات بترجع (قطع)</h3>@include('partials.bars', ['rows' => $r['retByProduct'], 'color' => 'linear-gradient(270deg,#E5484D,#FF9EA1)'])</div></div>
  @endif
</x-layouts.app>
