@php use App\Support\Nezamy; $editing = $customer->exists; @endphp
<x-layouts.app :title="$editing ? 'تعديل عميل' : 'عميل جديد'" tab="customers">
  <div class="form-page">
    <a class="crumb" href="{{ route('customers.index') }}">→ كل العملاء</a>
    <div class="form-title"><div class="bubble" style="width:48px;height:48px;font-size:22px;background:#F0EAFF">💜</div><h2>{{ $editing ? 'تعديل عميل' : 'عميل جديد' }}</h2></div>
    <form method="POST" action="{{ $editing ? route('customers.update', $customer) : route('customers.store') }}">
      @csrf @if($editing) @method('PUT') @endif
      <div class="sec"><div class="form">
        <label>الاسم<input name="name" value="{{ old('name', $customer->name) }}" required></label>
        <label>الموبايل<input name="phone" dir="ltr" value="{{ old('phone', $customer->phone) }}" required></label>
        <label>المحافظة<select name="gov">@foreach (Nezamy::GOVS as $g)<option @selected(old('gov', $customer->gov) === $g)>{{ $g }}</option>@endforeach</select></label>
        <label>جه منين؟<select name="source">@foreach (Nezamy::SOURCES as $s)<option @selected(old('source', $customer->source) === $s)>{{ $s }}</option>@endforeach</select></label>
        <label class="full">العنوان<input name="address" value="{{ old('address', $customer->address) }}"></label>
        <label class="full">ملاحظات<textarea name="notes" rows="2" placeholder="مثلاً: بتحب التغليف الهدايا، بتستلم بعد الساعة 5">{{ old('notes', $customer->notes) }}</textarea></label>
      </div></div>
      <div class="page-actions"><button class="btn coral">حفظ</button><a class="btn ghost" href="{{ route('customers.index') }}">إلغاء</a></div>
    </form>
  </div>
</x-layouts.app>
