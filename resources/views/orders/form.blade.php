@php use App\Support\Nezamy; $editing = $order->exists; $cust = old('customer_id', $order->customer_id ?? 'new'); @endphp
<x-layouts.app :title="$editing ? 'طلب #'.$order->number : 'طلب جديد'" tab="orders">
  <div class="form-page">
    <a class="crumb" href="{{ route('orders.index') }}">→ كل الطلبات</a>
    <div class="form-title"><div class="bubble" style="width:48px;height:48px;font-size:22px;background:var(--coral-soft)">📦</div><h2>{{ $editing ? 'طلب #'.$order->number : 'طلب جديد' }}</h2>@if($editing)<x-badge :status="$order->status" />@if($order->channel === 'link')<span class="chan">🔗 جه من لينك الطلب</span>@endif @endif</div>

    <form method="POST" action="{{ $editing ? route('orders.update', $order) : route('orders.store') }}" id="orderForm">
      @csrf @if($editing) @method('PUT') @endif
      <div class="sec"><div class="sec-t">👤 العميل</div>
        <select name="customer_id" id="oCust">
          <option value="new" @selected($cust === 'new')>+ عميل جديد</option>
          @foreach ($customers as $c)<option value="{{ $c->id }}" @selected((string) $cust === (string) $c->id)>{{ $c->name }} — {{ $c->phone }}</option>@endforeach
        </select>
        <div id="newCust" class="form subform" style="margin-top:12px">
          <label>الاسم<input name="new_name" value="{{ old('new_name') }}"></label>
          <label>الموبايل<input name="new_phone" dir="ltr" placeholder="01xxxxxxxxx" value="{{ old('new_phone') }}"></label>
          <label>المحافظة<select name="new_gov">@foreach (Nezamy::GOVS as $g)<option @selected(old('new_gov') === $g)>{{ $g }}</option>@endforeach</select></label>
          <label>جه منين؟<select name="new_source">@foreach (Nezamy::SOURCES as $s)<option @selected(old('new_source') === $s)>{{ $s }}</option>@endforeach</select></label>
          <label class="full">العنوان بالتفصيل<input name="new_address" value="{{ old('new_address') }}"></label>
          <div class="full muted small">لو الرقم ده متسجل قبل كده، الطلب هيترَبط بالعميل الموجود.</div>
        </div>
      </div>

      <div class="sec"><div class="sec-t">🛍️ المنتجات <span class="muted small" style="font-weight:400;margin-inline-start:auto">القطع بتتخصم من المخزن أول ما الطلب يتأكد</span></div>
        @if ($products->isEmpty())
          <div class="muted">لازم تضيفي منتجات الأول من <a href="{{ route('products.create') }}" style="color:var(--coral);font-weight:700">صفحة المنتجات</a>.</div>
        @else
          <div id="itemsBox"></div>
          <button type="button" class="btn ghost sm" style="margin-top:8px" id="addItem">+ منتج تاني</button>
        @endif
      </div>

      <div class="sec"><div class="sec-t">🚚 الشحن والدفع</div><div class="form">
        <label>مصاريف الشحن<input type="number" min="0" step="0.01" name="shipping" id="oShip" value="{{ old('shipping', $order->shipping) }}"></label>
        <label>خصم<input type="number" min="0" step="0.01" name="discount" id="oDisc" value="{{ old('discount', $order->discount) }}"></label>
        <label>طريقة الدفع<select name="payment">@foreach (Nezamy::PAYMENTS as $p)<option @selected(old('payment', $order->payment) === $p)>{{ $p }}</option>@endforeach</select></label>
        <label>شركة الشحن<select name="courier"><option value="">—</option>@foreach (Nezamy::COURIERS as $c)<option @selected(old('courier', $order->courier) === $c)>{{ $c }}</option>@endforeach</select></label>
        <label>رقم البوليصة<input name="tracking" dir="ltr" value="{{ old('tracking', $order->tracking) }}"></label>
        <label>الحالة<select name="status">@foreach (Nezamy::STATUSES as $k => $s)<option value="{{ $k }}" @selected(old('status', $order->status) === $k)>{{ $s['label'] }}</option>@endforeach</select></label>
        <label class="full">ملاحظات (ميعاد تسليم، تغليف هدية...)<textarea name="notes" rows="2">{{ old('notes', $order->notes) }}</textarea></label>
      </div></div>

      <div class="totals" id="totals"></div>

      @if ($editing && $order->events->count())
        <div class="timeline">@foreach ($order->events as $i => $e)@if($i)<span class="tl-arrow">←</span>@endif<span class="tl"><i style="background:{{ Nezamy::STATUSES[$e->status]['c'] }}"></i>{{ Nezamy::STATUSES[$e->status]['label'] }}<span class="muted">{{ $e->created_at->translatedFormat('j M، g:i a') }}{{ $e->user ? ' · '.explode(' ', $e->user->name)[0] : ($order->channel === 'link' && $i === 0 ? ' · العميلة من اللينك' : '') }}{{ $e->note ? ' · '.$e->note : '' }}</span></span>@endforeach</div>
      @endif

      @if ($editing && $order->channel === 'link' && $order->status === 'new')
        @php $ends = $order->holdEndsAt(auth()->user()->brand->hold_hours); @endphp
        <div class="timeline"><span class="tl">🔒 القطع دي محجوزة للعميلة لحد ما تأكدي الطلب أو تلغيه@if ($ends)<b style="color:#B87406">&nbsp;· هيتلغي تلقائي {{ $ends->diffForHumans() }} ({{ $ends->translatedFormat('l j M، g:i a') }}) لو متأكدش</b>@endif</span></div>
      @endif
      @if ($editing && ($m = $order->moneyState()))
        @php [$ml, $mc, $mb] = Nezamy::MONEY[$m]; @endphp
        <div class="timeline"><span class="tl">💰 الفلوس: <span class="money" style="margin:0;color:{{ $mc }};background:{{ $mb }}">{{ $ml }}</span>
          @if ($order->settlement)<span class="muted">تسوية {{ $order->settlement->courier }} يوم {{ $order->settlement->created_at->translatedFormat('j M') }}</span>@endif
          @if ($order->paid_at)<span class="muted">{{ $order->paid_at->translatedFormat('j M') }}</span>@endif</span>
          @unless ($order->isCod())<button class="btn ghost sm" form="paidForm">{{ $order->paid_at ? 'لسه موصلتش' : 'الفلوس وصلت ✓' }}</button>@endunless</div>
      @endif

      <div class="page-actions"><button class="btn coral">حفظ الطلب</button><a class="btn ghost" href="{{ route('orders.index') }}">إلغاء</a></div>
    </form>
    @if ($editing && ! $order->isCod())<form method="POST" action="{{ route('orders.paid', $order) }}" id="paidForm" class="inline">@csrf @method('PATCH')</form>@endif
  </div>
  @php $od = ['products' => $products, 'items' => array_values($items)]; @endphp
  <script type="application/json" id="orderData">{!! json_encode($od, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
</x-layouts.app>
