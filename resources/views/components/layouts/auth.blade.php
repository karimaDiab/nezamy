@props(['title' => 'نظامي', 'tabs' => null])
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }} · نظامي</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/nezamy.css') }}?v={{ filemtime(public_path('css/nezamy.css')) }}">
</head>
<body>
<div class="auth open">
  <div class="auth-card">
    <div class="auth-form"><div class="auth-box">
      <a class="auth-logo" href="{{ url('/') }}" style="text-decoration:none"><div class="logo">✦</div>نظامي</a>
      @if ($tabs)
        <div class="auth-tabs"><a href="{{ route('login') }}" class="{{ $tabs === 'login' ? 'on' : '' }}">تسجيل الدخول</a><a href="{{ route('register') }}" class="{{ $tabs === 'register' ? 'on' : '' }}">حساب جديد</a></div>
      @endif
      {{ $slot }}
    </div></div>
    <div class="auth-art">
      <h1>كل طلباتك في مكان واحد، من غير لخبطة</h1>
      <p>من أول رسالة على الواتساب لحد ما الفلوس توصل من شركة الشحن.</p>
      <div class="feat">
        <div><b><x-icon name="box" /></b>رحلة الطلب من "جديد" لحد "اتسلّم"</div>
        <div><b><x-icon name="warehouse" /></b>مخزن بيتحدّث لوحده مع كل طلب</div>
        <div><b><x-icon name="ruler" /></b>مقاسات وجداول قياسات للعميلة</div>
        <div><b><x-icon name="users" /></b>فريقك كله شغال على نفس البيانات</div>
      </div>
      <div class="peek2">✓ اتسلّم</div>
      <div class="peek"><div class="t"><b style="color:var(--plum)">#1024</b><span>النهارده</span></div><div class="n">منى أحمد</div><div class="t"><span>القاهرة · فستان M · بيج</span></div>
        <div class="r"><b>570 ج.م</b><span class="badge" style="background:#FFE7E0;color:#FF6B4A">مع الشحن</span></div></div>
    </div>
  </div>
</div>
<script src="{{ asset('js/nezamy.js') }}?v={{ filemtime(public_path('js/nezamy.js')) }}"></script>
</body>
</html>
