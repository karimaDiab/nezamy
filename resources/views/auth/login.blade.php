<x-layouts.auth title="تسجيل الدخول" tabs="login">
  <h2>نورتي تاني ✨</h2><div class="sub">سجّلي دخول علشان تكمّلي شغلك</div>
  @if (session('status'))<div class="flash">{{ session('status') }}</div>@endif
  <form method="POST" action="{{ route('login') }}">@csrf
    <label>الموبايل أو الإيميل<x-field name="login" icon="phone" dir="ltr" placeholder="01xxxxxxxxx" autocomplete="username" required autofocus /></label>
    <label><span class="lbl-row">كلمة السر<a href="{{ route('password.request') }}">نسيتي كلمة السر؟</a></span><x-field name="password" icon="lock" type="password" placeholder="اكتبي كلمة السر" autocomplete="current-password" required /></label>
    <div class="auth-row"><label><input type="checkbox" name="remember" value="1" checked>افتكريني على الجهاز ده</label></div>
    <button class="btn coral" type="submit">دخول <x-icon name="arrow" /></button>
  </form>
  <div class="auth-switch">معندكيش حساب؟ <a href="{{ route('register') }}">اعملي حساب جديد</a></div>
</x-layouts.auth>
