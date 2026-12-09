@php use App\Support\Nezamy; $editing = $supplier->exists; @endphp
<x-layouts.app :title="$editing ? 'تعديل مورد' : 'مورد جديد'" tab="suppliers">
  <div class="form-page">
    <a class="crumb" href="{{ $editing ? route('suppliers.show', $supplier) : route('suppliers.index') }}">→ {{ $editing ? $supplier->name : 'كل الموردين' }}</a>
    <div class="form-title"><div class="bubble" style="width:48px;height:48px;font-size:22px;background:#FFF1D6">🏭</div><h2>{{ $editing ? 'تعديل مورد' : 'مورد جديد' }}</h2></div>
    <form method="POST" action="{{ $editing ? route('suppliers.update', $supplier) : route('suppliers.store') }}">
      @csrf @if($editing) @method('PUT') @endif
      <div class="sec"><div class="form">
        <label>الاسم<input name="name" value="{{ old('name', $supplier->name) }}" required maxlength="120" placeholder="مثلاً: ورشة أم أحمد">@error('name')<span class="ferr">{{ $message }}</span>@enderror</label>
        <label>الموبايل<input name="phone" dir="ltr" value="{{ old('phone', $supplier->phone) }}" placeholder="01xxxxxxxxx">@error('phone')<span class="ferr">{{ $message }}</span>@enderror</label>
        <label>النوع<select name="kind">@foreach (Nezamy::SUPPLIER_KINDS as $k)<option @selected(old('kind', $supplier->kind) === $k)>{{ $k }}</option>@endforeach</select></label>
        <label class="full">ملاحظات<textarea name="notes" rows="2" maxlength="500" placeholder="مثلاً: بتسلّم كل أسبوعين، بتاخد نص المبلغ مقدم">{{ old('notes', $supplier->notes) }}</textarea></label>
      </div></div>
      <div class="page-actions"><button class="btn coral">حفظ</button><a class="btn ghost" href="{{ $editing ? route('suppliers.show', $supplier) : route('suppliers.index') }}">إلغاء</a>
        @if ($editing)<span class="grow"></span>@endif</div>
    </form>
    @if ($editing)
      <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}" data-confirm="المورد ده هيتحذف نهائي." data-yes="احذفي المورد" style="margin-top:10px">@csrf @method('DELETE')<button class="btn danger sm">🗑 حذف المورد</button></form>
    @endif
  </div>
</x-layouts.app>
