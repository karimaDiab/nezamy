@php $editing = $product->exists; @endphp
<x-layouts.app :title="$editing ? 'تعديل منتج' : 'منتج جديد'" tab="products">
  <div class="form-page">
    <a class="crumb" href="{{ route('products.index') }}">→ كل المنتجات</a>
    <div class="form-title"><div class="bubble" style="width:48px;height:48px;font-size:22px;background:var(--coral-soft)">🛍️</div><h2>{{ $editing ? 'تعديل منتج' : 'منتج جديد' }}</h2></div>
    <form method="POST" action="{{ $editing ? route('products.update', $product) : route('products.store') }}" id="productForm" enctype="multipart/form-data">
      @csrf @if($editing) @method('PUT') @endif
      <div class="sec pimg-sec"><div class="pimg-col">
        <label class="pimg" id="pImgBox">
          <img id="pImgPrev" src="{{ $product->imageUrl() }}" alt="" @unless($product->image) hidden @endunless>
          <span class="pimg-empty" @if($product->image) hidden @endif><b>📷 صورة المنتج</b><small>JPG أو PNG أو WEBP · لحد 5 ميجا<br>الأفضل صورة طولية بخلفية فاتحة</small></span>
          <input type="file" name="image" id="pImg" accept="image/jpeg,image/png,image/webp">
        </label>
        <div class="pimg-acts"><label class="btn ghost sm" for="pImg">{{ $product->image ? 'غيّري الصورة' : 'اختاري صورة' }}</label>
          @if ($product->image)<label class="chk small"><input type="checkbox" name="remove_image" value="1" id="pImgDel"> شيلي الصورة</label>@endif</div>
      </div><div class="form pimg-form">
        <label class="full">اسم المنتج<input name="name" value="{{ old('name', $product->name) }}" required></label>
        <label>الكود<input name="code" dir="ltr" value="{{ old('code', $product->code) }}"></label>
        <label>سعر البيع<input type="number" min="0" step="0.01" name="price" value="{{ old('price', $product->price) }}"></label>
        <label>التكلفة عليكي<input type="number" min="0" step="0.01" name="cost" value="{{ old('cost', $product->cost) }}"></label>
      </div></div>
      <div class="sec"><div class="sec-t">📏 المقاسات والألوان</div><div class="form">
        <label>مجموعة المقاسات<select name="size_set_id" id="pSet"><option value="">بدون مقاسات</option>@foreach ($sets as $s)<option value="{{ $s->id }}" @selected((string) old('size_set_id', $product->size_set_id) === (string) $s->id)>{{ $s->name }} ({{ implode(' ', $s->sizes) }})</option>@endforeach</select></label>
        <label>الألوان (افصلي بينهم بفاصلة)<input name="colors" id="pColors" placeholder="أسود، بيج، كحلي" value="{{ old('colors', implode('، ', $product->colors ?? [])) }}"></label>
        <div class="full" id="pSizes"></div>
      </div></div>
      <div class="sec"><div class="sec-t">📦 الكمية في المخزن</div><div id="pStock"></div>
        <div class="form" style="margin-top:14px"><label>نبّهيني لما المقاس يوصل لـ<input type="number" min="0" name="low_at" value="{{ old('low_at', $product->low_at ?? 3) }}"></label></div>
        @if($editing)<div class="muted small" style="margin-top:10px">أي تغيير في الكمية هنا بيتسجل في حركات المخزن كـ"جرد". للبضاعة الجديدة استخدمي <a href="{{ route('stock.receive', ['product' => $product->id]) }}" style="font-weight:700">توريد</a>.</div>@endif
      </div>
      <div class="page-actions"><button class="btn coral">حفظ</button><a class="btn ghost" href="{{ route('products.index') }}">إلغاء</a></div>
    </form>
  </div>
  @php $pd = ['sets' => $sets, 'sizes' => old('sizes', $product->sizes ?? []), 'stock' => old('stock', $stock), 'hasSets' => $sets->isNotEmpty()]; @endphp
  <script type="application/json" id="productData">{!! json_encode($pd, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
</x-layouts.app>
