@php use App\Support\Nezamy; @endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>بوالص الشحن · {{ $brand->name }}</title>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}body{margin:0;font-family:Cairo,system-ui,sans-serif;background:#F4EFEA;color:#221B2B}
.bar{position:sticky;top:0;background:#2A1F3D;color:#fff;padding:12px 20px;display:flex;gap:12px;align-items:center}
.bar b{flex:1}.bar button,.bar a{font:inherit;font-weight:700;border:0;border-radius:12px;padding:8px 16px;cursor:pointer;text-decoration:none}
.bar button{background:#FF6B4A;color:#fff}.bar a{background:rgba(255,255,255,.14);color:#fff}
.sheet{display:grid;grid-template-columns:1fr 1fr;gap:12px;padding:16px;max-width:900px;margin:auto}
.slip{background:#fff;border:2px dashed #2A1F3D;border-radius:14px;padding:14px;break-inside:avoid;page-break-inside:avoid;display:flex;flex-direction:column;gap:8px;font-size:13px}
.s-top{display:flex;justify-content:space-between;align-items:center;border-bottom:1.5px solid #E7DFD6;padding-bottom:8px}
.s-top .no{font-size:22px;font-weight:800}.s-top .br{text-align:left;font-size:12px;color:#6B6375}
.to{font-size:15px}.to b{font-size:17px}.ph{direction:ltr;text-align:right;font-weight:700;font-size:16px;letter-spacing:.5px}
.items{background:#F7F3EF;border-radius:10px;padding:8px 10px;font-size:12px;line-height:1.7}
.cod{display:flex;justify-content:space-between;align-items:center;border:2px solid #2A1F3D;border-radius:10px;padding:8px 12px}
.cod b{font-size:20px}.paid{background:#DDF5EC;border-color:#1FAA7C;color:#0F6E4F}
.meta{display:flex;justify-content:space-between;color:#6B6375;font-size:12px}
.empty{text-align:center;padding:80px 20px;color:#6B6375}
@media print{body{background:#fff}.bar{display:none}.sheet{padding:0;gap:8px;max-width:none}@page{size:A4;margin:10mm}}
@media (max-width:640px){.sheet{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="bar"><b>🖨 بوالص الشحن ({{ $orders->count() }})</b><a href="{{ route('shipping.index') }}">← رجوع</a>@if ($orders->isNotEmpty())<button onclick="print()">اطبعي</button>@endif</div>
@if ($orders->isEmpty())
  <div class="empty">مفيش طلبات للطباعة</div>
@else
<div class="sheet">
  @foreach ($orders as $o)
    <div class="slip">
      <div class="s-top"><div class="no">#{{ $o->number }}</div><div class="br"><b>{{ $brand->name }}</b>@if ($brand->phone)<div dir="ltr">{{ $brand->phone }}</div>@endif</div></div>
      <div class="to">إلى: <b>{{ $o->customer->name }}</b></div>
      <div class="ph">{{ $o->customer->phone }}</div>
      <div>{{ $o->customer->gov }}@if ($o->customer->address) — {{ $o->customer->address }}@endif</div>
      <div class="items">{{ $o->items->map(fn ($i) => $i->product->name.($i->variant->label() !== 'مقاس واحد' ? ' ('.$i->variant->label().')' : '').' ×'.$i->qty)->join(' · ') }}</div>
      @if ($o->isCod())
        <div class="cod"><span>المطلوب تحصيله</span><b>{{ Nezamy::money($o->total()) }}</b></div>
      @else
        <div class="cod paid"><span>مدفوع مقدم ({{ $o->payment }})</span><b>0 ج.م</b></div>
      @endif
      @if ($o->notes)<div class="muted">📝 {{ $o->notes }}</div>@endif
      <div class="meta"><span>{{ $o->pieces() }} قطعة</span><span>{{ $o->courier ?: '' }} {{ $o->tracking ?: '' }}</span><span>{{ now()->format('Y/m/d') }}</span></div>
    </div>
  @endforeach
</div>
@endif
</body>
</html>
