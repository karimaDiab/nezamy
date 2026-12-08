@php $edit = $set->exists; @endphp
<x-layouts.app :title="$edit ? 'تعديل مجموعة مقاسات' : 'مجموعة مقاسات جديدة'" tab="sizes">
  <div class="form-page">
    <a class="crumb" href="{{ route('sizes.index') }}">→ المقاسات</a>
    <div class="form-title"><div class="bubble" style="width:48px;height:48px;font-size:22px;background:#F0EAFF">📏</div><h2>{{ $edit ? 'تعديل «'.$set->name.'»' : 'مجموعة مقاسات جديدة' }}</h2></div>
    @php $sd = ['sizes' => old('sizes') ? \App\Support\Nezamy::splitList(old('sizes')) : $set->sizes, 'measures' => old('measures') !== null ? \App\Support\Nezamy::splitList(old('measures')) : $set->measures, 'chart' => (object) ($set->chart ?? [])]; @endphp
    <script type="application/json" id="sizeSetData">{!! json_encode($sd, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    <form method="POST" action="{{ $edit ? route('sizes.update', $set) : route('sizes.store') }}">
      @csrf @if($edit) @method('PUT') @endif
      <div class="sec"><div class="form">
        <label class="full">اسم المجموعة<input name="name" value="{{ old('name', $set->name) }}" placeholder="مثلاً: فساتين، بيجامات، أحذية" required></label>
        <label class="full">المقاسات بالترتيب من الصغير للكبير (افصلي بفاصلة)<input id="szSizes" name="sizes" value="{{ old('sizes', implode('، ', $set->sizes ?? [])) }}" placeholder="S، M، L، XL" required></label>
        <div class="full presets">جاهزة: @foreach ($presets as $l => $p)<button type="button" class="chip" data-preset="{{ $p }}">{{ $l }}</button>@endforeach</div>
        <label class="full">القياسات اللي في الجدول (اختياري)<input id="szMeas" name="measures" value="{{ old('measures', implode('، ', $set->measures ?? [])) }}" placeholder="الصدر، الوسط، الطول"></label>
      </div></div>
      <div class="sec"><div class="sec-t">📐 جدول القياسات <span class="muted small" style="font-weight:400">بالسنتيمتر</span></div><div id="szChart"></div></div>
      <div class="page-actions"><button class="btn coral">حفظ</button><a class="btn ghost" href="{{ route('sizes.index') }}">إلغاء</a></div>
    </form>
  </div>
</x-layouts.app>
