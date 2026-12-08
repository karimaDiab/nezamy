<x-layouts.auth title="حساب جديد" tabs="register">
  <h2>اعملي حسابك 👋</h2><div class="sub">دقيقة واحدة وتبدئي تنظّمي شغلك</div>
  <form method="POST" action="{{ route('register') }}">@csrf
    <div class="two">
      <label>اسمك<x-field name="name" icon="user" placeholder="منى أحمد" autocomplete="name" required autofocus /></label>
      <label>اسم البراند<x-field name="brand" icon="store" placeholder="Mona Boutique" required /></label>
    </div>
    <div class="two">
      <label>الإيميل<x-field name="email" icon="mail" type="email" dir="ltr" placeholder="you@mail.com" autocomplete="email" required /></label>
      <label>الموبايل (اختياري)<x-field name="phone" icon="phone" dir="ltr" placeholder="01xxxxxxxxx" autocomplete="tel" /></label>
    </div>
    <div class="two">
      <label>كلمة السر<x-field name="password" icon="lock" type="password" placeholder="8 على الأقل" autocomplete="new-password" required /></label>
      <label>تأكيدها<x-field name="password_confirmation" icon="lock" type="password" placeholder="اكتبيها تاني" autocomplete="new-password" required /></label>
    </div>
    <button class="btn coral" type="submit">إنشاء الحساب <x-icon name="arrow" /></button>
  </form>
  <div class="auth-switch">عندك حساب؟ <a href="{{ route('login') }}">سجّلي دخول</a></div>
  <div class="auth-note"><x-icon name="shield" /><span>بيانات البراند بتاعك ليكي لوحدك ولفريقك. الإيميل بنستخدمه لو نسيتي كلمة السر.</span></div>
</x-layouts.auth>
