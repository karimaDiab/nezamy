@props(['title' => null, 'tab' => null])
@php
  $u = auth()->user();
  $newCount = \App\Models\Order::where('status', 'new')->count();
  $nav = [
    ['dashboard', 'الرئيسية', 'home', 'dashboard'],
    ['orders.index', 'الطلبات', 'box', 'orders'],
    ['shipping.index', 'الشحن والتحصيل', 'truck', 'shipping'],
    ['customers.index', 'العملاء', 'users', 'customers'],
    ['products.index', 'المنتجات', 'bag', 'products'],
    ['stock.index', 'المخزن', 'warehouse', 'stock'],
    ['sizes.index', 'المقاسات', 'ruler', 'sizes'],
    ['production.index', 'التصنيع', 'scissors', 'production'],
    ['suppliers.index', 'الموردين', 'factory', 'suppliers'],
    ['expenses.index', 'المصروفات', 'wallet', 'expenses'],
    ['reports.index', 'التقارير', 'trend', 'reports'],
    ['settings.index', 'الإعدادات', 'gear', 'settings'],
  ];
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $title ? $title.' · ' : '' }}نظامي</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/nezamy.css') }}?v={{ filemtime(public_path('css/nezamy.css')) }}">
</head>
<body>
<div class="app">
  <aside>
    <a class="brand" href="{{ route('dashboard') }}" style="text-decoration:none;color:#fff"><div class="logo">✦</div><div>نظامي<small>{{ $u->brand->name }}</small></div></a>
    <button class="menu-btn" id="menuBtn" type="button" aria-label="القائمة"><x-icon name="menu" :stroke="2" /></button>
    <nav>
      @foreach ($nav as [$route, $label, $icon, $key])
        <a href="{{ route($route) }}" class="{{ $tab === $key ? 'active' : '' }}"><x-icon :name="$icon" />{{ $label }}@if ($key === 'orders' && $newCount)<span class="nav-n" title="طلبات جديدة">{{ $newCount }}</span>@endif</a>
      @endforeach
    </nav>
    <div class="side-foot"><b>جديد: لينك الطلب 🔗</b>العميلة تطلب بنفسها والطلب يوصلك هنا. <a href="{{ route('settings.index') }}#shop" style="color:#FFB39E;font-weight:700;text-decoration:none">هاتي اللينك ←</a></div>
    <div class="user-box {{ $tab === 'profile' ? 'on' : '' }}">
      <a class="who-click" href="{{ route('settings.index') }}#me" title="حسابي"><x-avatar :name="$u->name" :color="$u->brand->color" /><div style="min-width:0"><div class="n">{{ $u->name }}</div><div class="b">{{ $u->isOwner() ? 'صاحبة البراند' : 'فريق العمل' }}</div></div></a>
      <form method="POST" action="{{ route('logout') }}" data-confirm="هتخرجي من حسابك، وهتحتاجي كلمة السر علشان تدخلي تاني." data-yes="تسجيل خروج">@csrf<button title="تسجيل خروج" aria-label="تسجيل خروج"><x-icon name="logout" :stroke="2" /></button></form>
    </div>
  </aside>
  <main>
    @if ($errors->any() && ! ($hideErrors ?? false))
      <div class="err-list"><b>فيه حاجات محتاجة تتظبط:</b><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    {{ $slot }}
  </main>
</div>
<div class="overlay" id="overlay"><div class="modal small" id="modal"></div></div>
<script type="application/json" id="nzConst">{!! json_encode(['couriers' => \App\Support\Nezamy::COURIERS], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
<div class="toast" id="toast" data-msg="{{ session('ok') }}"></div>
<script src="{{ asset('js/nezamy.js') }}?v={{ filemtime(public_path('js/nezamy.js')) }}"></script>
@stack('scripts')
</body>
</html>
