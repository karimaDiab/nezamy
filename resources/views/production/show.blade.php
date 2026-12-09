@php use App\Support\Nezamy; $st = Nezamy::PROD[$p->status]; $open = $p->status === 'open'; @endphp
<x-layouts.app :title="'تصنيع #'.$p->number" tab="production">
  <x-page-hero icon="scissors" :title="'تصنيع #'.$p->number.' · '.$p->product->name" :sub="($p->supplier?->name ?? 'من غير ورشة').($p->due_on ? ' · التسليم '.$p->due_on->translatedFormat('j F') : '').($p->notes ? ' · '.$p->notes : '')" :stats="[
      ['label' => 'الحالة', 'value' => $p->isLate() ? 'متأخر ⏰' : $st['label'], 'icon' => 'clock'],
      ['label' => 'وصل', 'value' => $p->received().' من '.$p->planned(), 'icon' => 'layers'],
      ['label' => 'تكلفة القطعة', 'value' => Nezamy::money($p->unit_cost), 'icon' => 'wallet'],
      ['label' => 'تكلفة اللي وصل', 'value' => Nezamy::money($p->received() * $p->unit_cost), 'icon' => 'trend']]">
    <x-slot:actions>
      @if ($p->supplier)<a class="btn white" href="{{ route('suppliers.show', $p->supplier) }}">حساب {{ $p->supplier->name }}</a>@endif
    </x-slot:actions>
  </x-page-hero>

  <div class="card" style="margin-bottom:18px"><div class="pbar big"><i style="width:{{ $p->progress() }}%"></i></div><div class="pd-foot"><span>{{ $p->progress() }}% وصل</span><span>فاضل {{ $p->planned() - min($p->planned(), $p->received()) }} قطعة</span></div></div>

  <form method="POST" action="{{ route('production.receive', $p) }}">@csrf
    <div class="table-wrap" style="margin-bottom:18px"><table><thead><tr><th>المقاس</th><th>المطلوب</th><th>وصل</th><th>فاضل</th>@if ($open)<th style="width:160px">وصل دلوقتي</th>@endif</tr></thead><tbody>
      @foreach ($p->items as $i)
        <tr><td><b>{{ $i->variant->label() }}</b></td><td>{{ $i->qty }}</td><td style="color:var(--mint)"><b>{{ $i->received }}</b></td><td>{{ $i->left() ?: '✓' }}</td>
          @if ($open)<td><input class="qin" type="number" min="0" name="qty[{{ $i->product_variant_id }}]" value="{{ old('qty.'.$i->product_variant_id, $i->left() ?: '') }}" placeholder="0"></td>@endif</tr>
      @endforeach
    </tbody></table></div>
    @if ($open)
      <div class="card form settle-box" style="margin-bottom:18px">
        <label class="grow">ملاحظة (اختياري)<input name="note" maxlength="120" placeholder="مثلاً: الدفعة الأولى"></label>
        <label class="chk"><input type="checkbox" name="update_cost" value="1" checked> خلّي تكلفة {{ $p->product->name }} = {{ Nezamy::money($p->unit_cost) }}</label>
        <button class="btn coral">ضيفي للمخزن ✓</button>
      </div>
      @error('qty')<div class="flash err">{{ $message }}</div>@enderror
    @endif
  </form>
  @if ($open)
    <form method="POST" action="{{ route('production.close', $p) }}" data-confirm="{{ $p->received() ? 'الأمر هيتقفل على اللي وصل، واللي فاضل مش هيتستنى.' : 'أمر التصنيع ده هيتلغي.' }}" data-yes="{{ $p->received() ? 'اقفلي الأمر' : 'إلغاء الأمر' }}" style="margin-bottom:22px">@csrf @method('PATCH')
      <button class="btn danger sm">{{ $p->received() ? 'اقفلي الأمر على اللي وصل' : 'إلغاء الأمر' }}</button></form>
  @endif

  <div class="section-title">مرات الاستلام</div>
  <div class="table-wrap">
    @if ($receipts->isEmpty())
      <div class="empty"><div class="e">📦</div>لسه مفيش قطع وصلت من الأمر ده</div>
    @else
      <table><thead><tr><th>الوقت</th><th>اللي وصل</th><th>القطع</th><th>مين</th></tr></thead><tbody>
        @foreach ($receipts as $ms)
          <tr><td>{{ $ms->first()->created_at->translatedFormat('j M، g:i a') }}</td>
            <td>{{ $ms->map(fn ($m) => $p->items->firstWhere('product_variant_id', $m->product_variant_id)?->variant->label().' ×'.$m->qty)->join('، ') }}</td>
            <td><b>{{ $ms->sum('qty') }}</b></td><td class="muted">{{ $ms->first()->user?->name ?? '—' }}</td></tr>
        @endforeach
      </tbody></table>
    @endif
  </div>
</x-layouts.app>
