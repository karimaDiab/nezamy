@props(['brand', 'title' => null])
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="{{ $brand->color }}">
<title>{{ $title ? $title.' · ' : '' }}{{ $brand->name }}</title>
<meta property="og:title" content="اطلبي من {{ $brand->name }}">
@if ($brand->bio)<meta name="description" content="{{ $brand->bio }}"><meta property="og:description" content="{{ $brand->bio }}">@endif
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/nezamy.css') }}?v={{ filemtime(public_path('css/nezamy.css')) }}">
</head>
<body class="shop-page" style="--b:{{ $brand->color }}">
@php
  $ig = $brand->instagram ? (preg_match('/^https?:/', $brand->instagram) ? $brand->instagram : 'https://instagram.com/'.ltrim($brand->instagram, '@')) : null;
  $fb = $brand->facebook ? (preg_match('/^https?:/', $brand->facebook) ? $brand->facebook : 'https://'.ltrim($brand->facebook, '/')) : null;
@endphp
<header class="shop-cover"><i></i><i></i>
  <div class="shop-id">
    <a class="shop-av" href="{{ route('shop.show', $brand) }}">{{ \App\Support\Nezamy::initial($brand->name) }}</a>
    <div style="min-width:0">
      <h1>{{ $brand->name }}</h1>
      @if ($brand->bio)<p>{{ $brand->bio }}</p>@endif
      <div class="shop-links">
        @if ($brand->gov)<span><x-icon name="pin" />{{ $brand->gov }}</span>@endif
        @if ($ig)<a href="{{ $ig }}" target="_blank" rel="noopener">إنستجرام</a>@endif
        @if ($fb)<a href="{{ $fb }}" target="_blank" rel="noopener">فيسبوك</a>@endif
      </div>
    </div>
  </div>
</header>
<main class="shop-main">{{ $slot }}</main>
<footer class="shop-foot">الطلب بيوصل لـ {{ $brand->name }} على طول · <a href="{{ url('/') }}">بنظامي <span class="logo">✦</span></a></footer>
<div class="overlay" id="overlay"><div class="modal small" id="modal"></div></div>
<div class="toast" id="toast" data-msg="{{ session('ok') }}"></div>
<script src="{{ asset('js/nezamy.js') }}?v={{ filemtime(public_path('js/nezamy.js')) }}"></script>
<script src="{{ asset('js/shop.js') }}?v={{ filemtime(public_path('js/shop.js')) }}"></script>
</body>
</html>
