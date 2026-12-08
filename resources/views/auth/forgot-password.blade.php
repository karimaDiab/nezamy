<x-layouts.auth title="نسيت كلمة السر">
  <h2>نسيتي كلمة السر؟</h2><div class="sub">اكتبي الإيميل بتاعك وهنبعتلك رابط تغيّريها منه</div>
  @if (session('status'))<div class="flash">{{ session('status') }}</div>@endif
  <form method="POST" action="{{ route('password.email') }}">@csrf
    <label>الإيميل<x-field name="email" icon="mail" type="email" dir="ltr" placeholder="you@mail.com" required autofocus /></label>
    <button class="btn coral" type="submit">ابعتيلي الرابط <x-icon name="arrow" /></button>
  </form>
  <div class="auth-switch"><a href="{{ route('login') }}">رجوع لتسجيل الدخول</a></div>
</x-layouts.auth>
