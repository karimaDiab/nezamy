<x-layouts.auth title="كلمة سر جديدة">
  <h2>كلمة سر جديدة</h2><div class="sub">اختاري كلمة سر جديدة لحسابك</div>
  <form method="POST" action="{{ route('password.store') }}">@csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <label>الإيميل<x-field name="email" icon="mail" type="email" dir="ltr" :value="$email" required /></label>
    <label>كلمة السر الجديدة<x-field name="password" icon="lock" type="password" autocomplete="new-password" required /></label>
    <label>تأكيدها<x-field name="password_confirmation" icon="lock" type="password" autocomplete="new-password" required /></label>
    <button class="btn coral" type="submit">حفظ كلمة السر <x-icon name="arrow" /></button>
  </form>
</x-layouts.auth>
