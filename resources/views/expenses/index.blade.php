@php
  use App\Support\Nezamy; use App\Services\ReportService;
  $d = ReportService::delta($total, $prevTotal);
  $top = $byCat->keys()->first();
@endphp
<x-layouts.app title="المصروفات" tab="expenses">
  <x-page-hero icon="wallet" title="المصروفات" sub="إعلانات، مرتبات، إيجار، تغليف… كل جنيه بيطلع علشان البراند يشتغل" :stats="[
      ['label' => 'مصروفات '.$m->translatedFormat('F'), 'value' => Nezamy::money($total), 'icon' => 'wallet'],
      ['label' => 'عن الشهر اللي قبله', 'value' => $d === null ? '—' : ($d > 0 ? '↑ ' : ($d < 0 ? '↓ ' : '')).abs($d).'%', 'icon' => 'trend'],
      ['label' => 'أكبر بند', 'value' => $top ?: '—', 'icon' => 'pct'],
      ['label' => 'في المتوسط يومياً', 'value' => Nezamy::money($days ? $total / $days : 0), 'icon' => 'cal']]">
    <x-slot:actions>
      <div class="seg"><a href="{{ route('expenses.index', ['m' => $m->subMonthNoOverflow()->format('Y-m')]) }}">→</a><a class="on">{{ $m->translatedFormat('F Y') }}</a>@unless ($isNow)<a href="{{ route('expenses.index', ['m' => $m->addMonthNoOverflow()->format('Y-m')]) }}">←</a>@endunless</div>
    </x-slot:actions>
  </x-page-hero>

  <div class="grid2">
    <form class="card" method="POST" action="{{ route('expenses.store') }}">@csrf
      <h3>➕ مصروف جديد</h3>
      <div class="cat-pick">@foreach (Nezamy::EXPENSES as $c => $i)<label><input type="radio" name="category" value="{{ $c }}" @checked(old('category', 'إعلانات') === $c)><span>{{ $i }} {{ $c }}</span></label>@endforeach</div>
      @error('category')<div class="ferr">{{ $message }}</div>@enderror
      <div class="form" style="margin-top:14px">
        <label>المبلغ<input name="amount" type="number" step="0.01" min="0.01" inputmode="decimal" required value="{{ old('amount') }}">@error('amount')<span class="ferr">{{ $message }}</span>@enderror</label>
        <label>التاريخ<input name="on" type="date" required value="{{ old('on', $isNow ? today()->toDateString() : $m->endOfMonth()->toDateString()) }}" max="{{ today()->toDateString() }}">@error('on')<span class="ferr">{{ $message }}</span>@enderror</label>
        <label class="full">التفاصيل<input name="note" maxlength="300" value="{{ old('note') }}" placeholder="مثلاً: إعلان فيسبوك لكوليكشن الشتا"></label>
      </div>
      <button class="btn coral" style="margin-top:14px">سجّلي المصروف</button>
    </form>
    <div class="card"><h3>📊 المصروفات حسب البند</h3>
      @if ($byCat->isEmpty())
        <div class="none">لسه مفيش مصروفات في {{ $m->translatedFormat('F') }}</div>
      @else
        @php $max = $byCat->max(); @endphp
        @foreach ($byCat as $c => $v)
          <a class="barrow cat-row {{ $cat === $c ? 'on' : '' }}" href="{{ route('expenses.index', ['m' => $m->format('Y-m'), 'cat' => $cat === $c ? null : $c]) }}" title="{{ $c }}: {{ Nezamy::money($v) }} ({{ round($v / max(1, $total) * 100) }}%)">
            <span class="lbl">{{ Nezamy::EXPENSES[$c] ?? '🧾' }} {{ $c }}</span><div class="bar"><span style="width:{{ $v / $max * 100 }}%;background:linear-gradient(270deg,#E0900C,#FFD27A)"></span></div><span class="muted">{{ Nezamy::money($v) }}</span></a>
        @endforeach
        <div class="muted small" style="margin-top:8px">دوسي على أي بند علشان تشوفي تفاصيله</div>
      @endif
    </div>
  </div>

  <div class="section-title">{{ $cat ? 'مصروفات '.$cat : 'كل المصروفات' }} — {{ $m->translatedFormat('F Y') }} @if($cat)<a class="small" href="{{ route('expenses.index', ['m' => $m->format('Y-m')]) }}" style="color:var(--coral)">(عرض الكل)</a>@endif</div>
  <div class="table-wrap">
    @if ($list->isEmpty())
      <div class="empty"><div class="e">🧾</div>مفيش مصروفات هنا</div>
    @else
      <table><thead><tr><th>التاريخ</th><th>البند</th><th>التفاصيل</th><th>المبلغ</th><th>سجّلها</th><th></th></tr></thead><tbody>
        @foreach ($list as $e)
          <tr><td>{{ $e->on->translatedFormat('j M') }}</td><td><span class="tag">{{ Nezamy::EXPENSES[$e->category] ?? '🧾' }} {{ $e->category }}</span></td><td>{{ $e->note ?: '—' }}</td><td><b>{{ Nezamy::money($e->amount) }}</b></td><td class="muted small">{{ $e->user?->name ?? '—' }}</td>
            <td><form method="POST" action="{{ route('expenses.destroy', $e) }}" class="inline" data-confirm="المصروف ده هيتمسح." data-yes="امسحي">@csrf @method('DELETE')<button class="btn danger sm" title="مسح">🗑</button></form></td></tr>
        @endforeach
      </tbody></table>
    @endif
  </div>
</x-layouts.app>
