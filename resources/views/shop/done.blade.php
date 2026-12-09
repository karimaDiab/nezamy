@php
  use App\Support\Nezamy;
  $wa = $brand->phone ? 'https://wa.me/2'.$brand->phone.'?text='.rawurlencode('أهلاً، أنا '.$order->customer->name.' وعملت طلب رقم #'.$order->number.' من اللينك 💜') : null;
@endphp
<x-layouts.shop :brand="$brand" title="طلبك وصل">
  <div class="done" data-clear="nezamy-cart-{{ $brand->slug }}">
    <div class="done-check">✓</div>
    <h2>طلبك وصل يا {{ explode(' ', $order->customer->name)[0] }} 💜</h2>
    <p class="muted">رقم الطلب <b class="ono" style="font-size:18px">#{{ $order->number }}</b> — هنكلمك على <span dir="ltr">{{ $order->customer->phone }}</span> علشان نأكد ونحدد ميعاد التوصيل.</p>
    <div class="sec done-sum">
      @foreach ($order->items as $i)
        <div class="mv"><div class="thumb" style="background:linear-gradient(135deg,{{ implode(',', Nezamy::gradFor($i->product->name)) }})">{{ Nezamy::initial($i->product->name) }}</div><div style="min-width:0"><div class="t">{{ $i->product->name }}</div><div class="s">{{ $i->variant->label() }} · {{ $i->qty }} × {{ Nezamy::money($i->price) }}</div></div><span class="q">{{ Nezamy::money($i->qty * $i->price) }}</span></div>
      @endforeach
      <div class="sum-rows"><div><span>المنتجات</span><b>{{ Nezamy::money($order->subtotal()) }}</b></div><div><span>الشحن لـ {{ $order->customer->gov }}</span><b>{{ Nezamy::money($order->shipping) }}</b></div><div class="big"><span>المطلوب عند الاستلام</span><b>{{ Nezamy::money($order->total()) }}</b></div></div>
    </div>
    <div class="done-acts">
      @if ($wa)<a class="btn coral" href="{{ $wa }}" target="_blank" rel="noopener">💬 كلّمينا على الواتساب</a>@endif
      <a class="btn ghost" href="{{ route('shop.show', $brand) }}">اطلبي حاجة تانية</a>
    </div>
  </div>
</x-layouts.shop>
