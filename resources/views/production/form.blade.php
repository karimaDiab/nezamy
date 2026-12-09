@php use App\Support\Nezamy; $sup = (int) request('supplier', old('supplier_id')); @endphp
<x-layouts.app title="أمر تصنيع جديد" tab="production">
  <div class="form-page">
    <a class="crumb" href="{{ route('production.index') }}">→ التصنيع</a>
    <div class="form-title"><div class="bubble" style="width:48px;height:48px;font-size:22px;background:#D9F4F3">✂️</div><h2>أمر تصنيع جديد</h2></div>
    <div class="sec"><div class="form"><label class="full">المنتج<select onchange="location.href='{{ route('production.create') }}?product='+this.value+'{{ $sup ? '&supplier='.$sup : '' }}'">@foreach ($products as $x)<option value="{{ $x->id }}" @selected($x->id === $product->id)>{{ $x->name }}{{ $x->code ? ' — '.$x->code : '' }}</option>@endforeach</select></label></div></div>
    <form method="POST" action="{{ route('production.store') }}">
      @csrf <input type="hidden" name="product_id" value="{{ $product->id }}">
      <div class="sec"><div class="form">
        <label>الورشة / المصنع<select name="supplier_id"><option value="">— من غير ورشة —</option>@foreach ($suppliers as $s)<option value="{{ $s->id }}" @selected($sup === $s->id)>{{ $s->name }} ({{ $s->kind }})</option>@endforeach</select>
          <a class="small" href="{{ route('suppliers.create') }}" style="color:var(--coral)">+ ضيفي ورشة جديدة</a></label>
        <label>تكلفة القطعة (مصنعية + خامات)<input name="unit_cost" type="number" step="0.01" min="0" inputmode="decimal" value="{{ old('unit_cost', $product->cost ?: '') }}" placeholder="0">@error('unit_cost')<span class="ferr">{{ $message }}</span>@enderror</label>
        <label>ميعاد التسليم<input name="due_on" type="date" value="{{ old('due_on', today()->addDays(14)->toDateString()) }}"></label>
      </div></div>
      <div class="sec"><div class="sec-t">عايزة كام قطعة من كل مقاس؟</div>
        @include('stock.matrix', ['p' => $product, 'mode' => 'in'])
        @error('qty')<div class="ferr" style="margin-top:8px">{{ $message }}</div>@enderror</div>
      <div class="sec"><div class="form"><label class="full">ملاحظات للورشة<input name="notes" maxlength="500" value="{{ old('notes') }}" placeholder="مثلاً: نفس باترون المرة اللي فاتت، زراير دهبي"></label></div></div>
      <div class="page-actions"><button class="btn coral">اعملي الأمر</button><a class="btn ghost" href="{{ route('production.index') }}">إلغاء</a></div>
    </form>
  </div>
</x-layouts.app>
