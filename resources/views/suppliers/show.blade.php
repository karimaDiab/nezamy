@php use App\Support\Nezamy; $s = $supplier; @endphp
<x-layouts.app :title="$s->name" tab="suppliers">
  <x-page-hero icon="factory" :title="$s->name" :sub="$s->kind.($s->phone ? ' · '.$s->phone : '').($s->notes ? ' · '.$s->notes : '')" :stats="[
      ['label' => $balance >= 0 ? 'عليكي له' : 'ليكي عنده', 'value' => Nezamy::money(abs($balance)), 'icon' => 'wallet'],
      ['label' => 'كل المشتريات والتصنيع', 'value' => Nezamy::money($bought), 'icon' => 'bag'],
      ['label' => 'كل اللي اتدفع', 'value' => Nezamy::money($paid), 'icon' => 'trend']]">
    <x-slot:actions>
      <a class="btn white" href="{{ route('suppliers.edit', $s) }}">تعديل</a>
      @if ($s->kind === 'مصنع / ورشة')<a class="btn white" href="{{ route('production.create', ['supplier' => $s->id]) }}">✂ أمر تصنيع</a>@endif
    </x-slot:actions>
  </x-page-hero>

  <div class="grid2">
    <form class="card" method="POST" action="{{ route('suppliers.entries.store', $s) }}">@csrf <input type="hidden" name="type" value="purchase">
      <h3>🧾 فاتورة شراء</h3>
      <div class="form">
        <label>قيمة الفاتورة<input name="amount" type="number" step="0.01" min="0.01" inputmode="decimal" required value="{{ old('type') === 'purchase' ? old('amount') : '' }}"></label>
        <label>دفعتي منها كام؟<input name="paid" type="number" step="0.01" min="0" inputmode="decimal" placeholder="0" value="{{ old('type') === 'purchase' ? old('paid') : '' }}"></label>
        <label>التاريخ<input name="on" type="date" value="{{ old('on', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></label>
        <label class="full">البيان<input name="note" maxlength="300" placeholder="مثلاً: 40 متر كتان بيج" value="{{ old('type') === 'purchase' ? old('note') : '' }}"></label>
      </div>
      @if ($errors->any() && old('type') === 'purchase')<div class="ferr" style="margin-top:8px">{{ $errors->first() }}</div>@endif
      <button class="btn coral" style="margin-top:14px">سجّلي الفاتورة</button>
    </form>
    <form class="card" method="POST" action="{{ route('suppliers.entries.store', $s) }}">@csrf <input type="hidden" name="type" value="payment">
      <h3>💸 دفعة للمورد</h3>
      <div class="form">
        <label>المبلغ<input name="amount" type="number" step="0.01" min="0.01" inputmode="decimal" required value="{{ old('type') === 'payment' ? old('amount') : ($balance > 0 ? $balance : '') }}"></label>
        <label>التاريخ<input name="on" type="date" value="{{ old('on', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></label>
        <label class="full">ملاحظة<input name="note" maxlength="300" placeholder="مثلاً: فودافون كاش" value="{{ old('type') === 'payment' ? old('note') : '' }}"></label>
      </div>
      @if ($errors->any() && old('type') === 'payment')<div class="ferr" style="margin-top:8px">{{ $errors->first() }}</div>@endif
      <button class="btn tint" style="--c:var(--mint);margin-top:14px">سجّلي الدفعة ✓</button>
    </form>
  </div>

  @if ($productions->isNotEmpty())
    <div class="section-title">أوامر التصنيع عند {{ $s->name }}</div>
    <div class="prod-grid" style="margin-bottom:22px">@foreach ($productions as $p)@include('production.card', ['p' => $p])@endforeach</div>
  @endif

  <div class="section-title">كشف الحساب</div>
  <div class="table-wrap">
    @if ($rows->isEmpty())
      <div class="empty"><div class="e">🧾</div>لسه مفيش حركات. سجّلي أول فاتورة أو دفعة من فوق.</div>
    @else
      <table><thead><tr><th>التاريخ</th><th>الحركة</th><th>البيان</th><th>عليكي</th><th>دفعتي</th><th>الرصيد</th><th></th></tr></thead><tbody>
        @foreach ($rows as ['e' => $e, 'bal' => $bal])
          @php $t = Nezamy::ENTRIES[$e->type]; @endphp
          <tr><td>{{ $e->on->translatedFormat('j M Y') }}<div class="muted small">{{ $e->user?->name }}</div></td>
            <td><span class="badge" style="background:{{ $t['bg'] }};color:{{ $t['c'] }}">{{ $t['i'] }} {{ $t['label'] }}</span></td>
            <td>{{ $e->note ?: '—' }}@if ($e->production)<div><a class="small" href="{{ route('production.show', $e->production) }}">أمر تصنيع #{{ $e->production->number }} ←</a></div>@endif</td>
            <td>{{ $e->type !== 'payment' ? Nezamy::money($e->amount) : '' }}</td>
            <td style="color:var(--mint)">{{ $e->type === 'payment' ? Nezamy::money($e->amount) : '' }}</td>
            <td><b>{{ Nezamy::money($bal) }}</b></td>
            <td>@if ($e->type !== 'production')<form method="POST" action="{{ route('suppliers.entries.destroy', [$s, $e]) }}" class="inline" data-confirm="الحركة دي هتتمسح من حساب المورد." data-yes="امسحي">@csrf @method('DELETE')<button class="btn danger sm" title="مسح">🗑</button></form>@endif</td></tr>
        @endforeach
      </tbody></table>
    @endif
  </div>
</x-layouts.app>
