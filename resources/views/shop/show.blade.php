@php use App\Support\Nezamy; @endphp
<x-layouts.shop :brand="$brand">
  <div class="trust">
    <div><span class="ti">🚚</span><b>توصيل لكل المحافظات</b><small>القاهرة والجيزة {{ Nezamy::money($brand->ship_near) }} · باقي المحافظات {{ Nezamy::money($brand->ship_far) }}</small></div>
    <div><span class="ti">💵</span><b>الدفع عند الاستلام</b><small>مش هتدفعي حاجة غير لما الطلب يوصلك</small></div>
    <div><span class="ti">📞</span><b>بنأكد معاكي الأول</b><small>هنكلمك نراجع المقاس والعنوان قبل الشحن</small></div>
  </div>
  @if ($brand->shop_note)<div class="shop-note">📣 {{ $brand->shop_note }}</div>@endif

  @if (! count($catalog))
    <div class="table-wrap"><div class="empty"><div class="e">🌸</div>لسه مفيش منتجات هنا، ارجعيلنا قريب.</div></div>
  @else
    <div class="shop-h sp-head"><h2>اختاري اللي عاجبك</h2><span class="muted small">{{ count($catalog) }} {{ count($catalog) > 10 || count($catalog) < 3 ? 'منتج' : 'منتجات' }} · اختاري المقاس واللون وضيفي للطلب</span></div>
    <div class="sp-grid" id="spGrid"></div>

    <section class="checkout" id="checkout">
      <div class="shop-h"><h2>طلبك</h2><span class="muted small" id="ckCount"></span></div>
      @if ($errors->any())
        <div class="err-list" id="ckErrors"><b>فيه حاجات محتاجة تتظبط:</b><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
      @endif
      <div class="ck-grid">
        <div class="sec"><div class="sec-t">🛍️ القطع</div><div id="cartList"></div></div>
        <form class="sec" method="POST" action="{{ route('shop.store', $brand) }}" id="ckForm">
          @csrf
          <div class="sec-t">📦 بيانات التوصيل</div>
          <div class="form">
            <label>اسمك<input name="name" value="{{ old('name') }}" autocomplete="name" required maxlength="120"></label>
            <label>رقم الموبايل<input name="phone" value="{{ old('phone') }}" dir="ltr" inputmode="tel" autocomplete="tel" placeholder="01xxxxxxxxx" required pattern="01[0-9]{9}"></label>
            <label>المحافظة<select name="gov" id="ckGov" required><option value="">اختاري…</option>@foreach (Nezamy::GOVS as $g)<option @selected(old('gov') === $g)>{{ $g }}</option>@endforeach</select></label>
            <label>طريقة الدفع<select name="payment">@foreach (Nezamy::PAYMENTS as $p)<option @selected(old('payment') === $p)>{{ $p }}</option>@endforeach</select></label>
            <label class="full">العنوان بالتفصيل<textarea name="address" required maxlength="255" placeholder="المنطقة، الشارع، رقم العمارة والدور">{{ old('address') }}</textarea></label>
            <label class="full">ملاحظات (اختياري)<input name="notes" value="{{ old('notes') }}" maxlength="500" placeholder="مثلاً: ميعاد مناسب للتوصيل"></label>
            <label class="hp" aria-hidden="true">سيبي الخانة دي فاضية<input name="website" tabindex="-1" autocomplete="off"></label>
          </div>
          <div class="sum-rows" id="ckTotals"></div>
          <button class="btn coral ck-send" id="ckSend">ابعتي الطلب</button>
          <div class="muted small" style="text-align:center;margin-top:10px">مش هتدفعي حاجة دلوقتي — هنكلمك نأكد الطلب الأول.</div>
        </form>
      </div>
    </section>

    <a class="cart-bar" id="cartBar" href="#checkout"><span class="cb-n" id="cbN"></span><span class="cb-t" id="cbT"></span><span class="cb-go">كمّلي الطلب ←</span></a>
    <script type="application/json" id="shopData">{!! json_encode(['key' => 'nezamy-cart-'.$brand->slug, 'products' => $catalog, 'near' => $brand->ship_near, 'far' => $brand->ship_far, 'errors' => $errors->any()], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
  @endif
</x-layouts.shop>
