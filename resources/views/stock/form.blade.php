@php $IN = $mode === 'in'; @endphp
<x-layouts.app :title="$IN ? 'توريد بضاعة' : 'جرد المخزن'" tab="stock">
  <div class="form-page">
    <a class="crumb" href="{{ route('stock.index') }}">→ المخزن</a>
    <div class="form-title"><div class="bubble" style="width:48px;height:48px;font-size:22px;background:{{ $IN ? '#DDF5EC' : '#F0EAFF' }}">{{ $IN ? '📥' : '📋' }}</div><h2>{{ $IN ? 'توريد بضاعة' : 'جرد المخزن' }}</h2></div>
    <div class="sec"><div class="form"><label class="full">المنتج<select onchange="location.href='{{ $IN ? route('stock.receive') : route('stock.count') }}?product='+this.value">@foreach ($products as $x)<option value="{{ $x->id }}" @selected($x->id === $product->id)>{{ $x->name }}{{ $x->code ? ' — '.$x->code : '' }}</option>@endforeach</select></label></div></div>
    <form method="POST" action="{{ route('stock.store', $mode) }}">
      @csrf <input type="hidden" name="product_id" value="{{ $product->id }}">
      <div class="sec"><div class="sec-t">{{ $IN ? 'كام قطعة وصلت من كل مقاس؟' : 'اكتبي العدد اللي على الرف فعلاً' }}</div>
        @include('stock.matrix', ['p' => $product, 'mode' => $mode])</div>
      <div class="sec"><div class="form">
        @if ($IN)
          <label>من مورد؟ (اختياري)<select name="supplier_id"><option value="">—</option>@foreach ($suppliers as $sp)<option value="{{ $sp->id }}" @selected((int) old('supplier_id') === $sp->id)>{{ $sp->name }}</option>@endforeach</select></label>
          <label>قيمة الفاتورة<input name="amount" type="number" step="0.01" min="0" inputmode="decimal" value="{{ old('amount') }}" placeholder="بتتسجل على حساب المورد">@error('amount')<span class="ferr">{{ $message }}</span>@enderror</label>
        @endif
        <label class="full">ملاحظة<input name="note" value="{{ old('note') }}" placeholder="{{ $IN ? 'مثلاً: فاتورة رقم 52' : 'مثلاً: جرد آخر الشهر' }}"></label></div></div>
      <div class="page-actions"><button class="btn coral">{{ $IN ? 'ضيفي للمخزن' : 'حفظ الجرد' }}</button><a class="btn ghost" href="{{ route('stock.index') }}">إلغاء</a></div>
    </form>
  </div>
</x-layouts.app>
