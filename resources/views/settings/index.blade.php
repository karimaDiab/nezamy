@php use App\Support\Nezamy; $owner = $user->isOwner(); @endphp
<x-layouts.app title="الإعدادات" tab="settings">
  <x-page-hero icon="gear" title="الإعدادات" sub="بيانات البراند وحسابك وفريق العمل" :stats="[
      ['label' => 'المنتجات', 'value' => $stats['products'], 'icon' => 'box'],
      ['label' => 'العملاء', 'value' => $stats['customers'], 'icon' => 'users'],
      ['label' => 'الطلبات', 'value' => $stats['orders'], 'icon' => 'bag'],
      ['label' => 'آخر رقم طلب', 'value' => '#'.$brand->order_seq, 'icon' => 'hash']]" />

  <div class="pf-grid">
    <div class="pf-col">
      <div class="card" id="brand"><h3>🏷️ بيانات البراند</h3>
        @if ($owner)
          <form method="POST" action="{{ route('settings.brand') }}">@csrf @method('PUT')
            <div class="pf-form">
              <label>اسم البراند<input name="name" value="{{ old('name', $brand->name) }}" required></label>
              <label>موبايل البراند<input name="phone" dir="ltr" value="{{ old('phone', $brand->phone) }}" placeholder="01xxxxxxxxx"></label>
              <label>المحافظة<select name="gov"><option value="">—</option>@foreach (Nezamy::GOVS as $g)<option @selected(old('gov', $brand->gov) === $g)>{{ $g }}</option>@endforeach</select></label>
              <label>صفحة فيسبوك<input name="facebook" dir="ltr" value="{{ old('facebook', $brand->facebook) }}" placeholder="facebook.com/..."></label>
              <label class="full">نبذة عن البراند<textarea name="bio" placeholder="مثلاً: فساتين صيفي قطن 100% بتصميمات خاصة">{{ old('bio', $brand->bio) }}</textarea></label>
              <label>حساب إنستجرام<input name="instagram" dir="ltr" value="{{ old('instagram', $brand->instagram) }}" placeholder="@username"></label>
              <label>لون البراند<div class="pf-colors">@foreach ($colors as $c)<label style="cursor:pointer"><input type="radio" name="color" value="{{ $c }}" style="display:none" @checked(old('color', $brand->color) === $c) onchange="this.closest('.pf-colors').querySelectorAll('button').forEach(b=>b.classList.toggle('on',b.dataset.c===this.value))"><button type="button" tabindex="-1" data-c="{{ $c }}" style="background:{{ $c }};pointer-events:none" class="{{ old('color', $brand->color) === $c ? 'on' : '' }}" aria-label="لون"></button></label>@endforeach</div></label>
            </div>
            <div class="pf-save"><button class="btn coral">حفظ بيانات البراند</button></div>
          </form>
        @else
          <div class="muted" style="line-height:1.9"><b style="color:var(--ink)">{{ $brand->name }}</b>{{ $brand->gov ? ' · '.$brand->gov : '' }}<br>{{ $brand->bio }}</div>
          <div class="muted small" style="margin-top:8px">صاحبة البراند بس هي اللي تقدر تعدّل البيانات دي.</div>
        @endif
      </div>

      <div class="card" id="me"><h3>✏️ بياناتي</h3>
        <form method="POST" action="{{ route('settings.me') }}">@csrf @method('PUT')
          <div class="pf-form">
            <label>الاسم<input name="name" value="{{ old('name', $user->name) }}" required></label>
            <label>الإيميل<input name="email" type="email" dir="ltr" value="{{ old('email', $user->email) }}" required></label>
            <label>الموبايل (تقدري تدخلي بيه)<input name="phone" dir="ltr" value="{{ old('phone', $user->phone) }}" placeholder="01xxxxxxxxx"></label>
          </div>
          <div class="pf-save"><button class="btn coral">حفظ بياناتي</button></div>
        </form>
      </div>

      <div class="card"><h3>🔒 تغيير الباسورد</h3>
        <form method="POST" action="{{ route('settings.password') }}">@csrf @method('PUT')
          <div class="pf-form">
            <label class="full">الباسورد الحالي<input type="password" name="current_password" autocomplete="current-password" required></label>
            <label>الباسورد الجديد<input type="password" name="password" autocomplete="new-password" required></label>
            <label>اكتبيه تاني<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
          </div>
          <div class="pf-save"><button class="btn">تغيير الباسورد</button></div>
        </form>
      </div>
    </div>

    <div class="pf-col">
      @php $link = route('shop.show', $brand); @endphp
      <div class="card" id="shop"><h3>🔗 لينك الطلب <span class="tag" style="margin-inline-start:auto;{{ $brand->shop_open ? 'background:#DDF5EC;color:#1FAA7C' : 'background:#FDE4E4;color:#E5484D' }}">{{ $brand->shop_open ? 'مفتوح' : 'مقفول' }}</span></h3>
        <p class="muted small" style="line-height:1.8;margin:0 0 10px">حطّيه في البايو وابعتيه في الرسايل: العميلة بتختار المقاس واللون من اللي متاح عندك، والطلب بيوصلك هنا "جديد".</p>
        <div class="link-box"><span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $link }}</span></div>
        <div style="display:flex;gap:8px;margin-top:10px;flex-wrap:wrap"><button type="button" class="btn sm" data-copy="{{ $link }}" data-copy-msg="اللينك اتنسخ ✓ ابعتيه للعميلات">📋 نسخ اللينك</button><a class="btn ghost sm" href="{{ $link }}" target="_blank" rel="noopener">فتح اللينك ↗</a></div>
        @if ($owner)
          <form method="POST" action="{{ route('settings.shop') }}" style="margin-top:16px;border-top:1px dashed var(--line);padding-top:14px">@csrf @method('PUT')
            <div class="pf-form">
              <label class="full" style="flex-direction:row;align-items:center;gap:10px;color:var(--ink);font-weight:600"><input type="hidden" name="shop_open" value="0"><input type="checkbox" name="shop_open" value="1" style="width:18px;height:18px;accent-color:var(--coral)" @checked(old('shop_open', $brand->shop_open))> اللينك بيستقبل طلبات</label>
              <label class="full">آخر اللينك<div style="display:flex;align-items:center;gap:6px;direction:ltr"><span class="muted small" style="white-space:nowrap">{{ url('s') }}/</span><input name="slug" value="{{ old('slug', $brand->slug) }}" dir="ltr" required></div></label>
              <label>شحن القاهرة والجيزة<input type="number" min="0" name="ship_near" value="{{ old('ship_near', $brand->ship_near + 0) }}" required></label>
              <label>شحن باقي المحافظات<input type="number" min="0" name="ship_far" value="{{ old('ship_far', $brand->ship_far + 0) }}" required></label>
              <label class="full">الحجز لطلبات اللينك<select name="hold_hours">@foreach ([12 => '12 ساعة', 24 => '24 ساعة (يوم)', 48 => '48 ساعة (يومين)', 72 => '72 ساعة (3 أيام)', 0 => 'من غير إلغاء تلقائي'] as $h => $l)<option value="{{ $h }}" @selected((int) old('hold_hours', $brand->hold_hours) === $h)>{{ $l }}</option>@endforeach</select>
                <span class="muted small">القطع بتتحجز للعميلة، ولو الطلب متأكدش في المدة دي بيتلغي لوحده وترجع متاحة.</span></label>
              <label class="full">رسالة فوق المنتجات (اختياري)<input name="shop_note" value="{{ old('shop_note', $brand->shop_note) }}" maxlength="300" placeholder="مثلاً: التوصيل من 2 لـ 4 أيام · الاستبدال خلال 3 أيام"></label>
            </div>
            <div class="pf-save"><button class="btn coral sm">حفظ</button></div>
          </form>
        @endif
      </div>

      @if ($owner)
      <div class="card" id="wa"><h3>💬 إشعار واتساب للطلبات <span class="tag" style="margin-inline-start:auto;{{ $brand->wa_on ? 'background:#DDF5EC;color:#1FAA7C' : '' }}">{{ $brand->wa_on ? 'شغّال' : 'متوقف' }}</span></h3>
        <p class="muted small" style="line-height:1.8;margin:0 0 10px">أول ما عميلة تطلب من لينك الطلب، يوصلك واتساب فيه رقم الطلب والعميلة والمنتجات والإجمالي ولينك يفتح الطلب. الإرسال عن طريق خدمة CallMeBot المجانية.</p>
        <ol class="wa-steps">
          <li>افتحي <a href="https://www.callmebot.com/blog/free-api-whatsapp-messages/" target="_blank" rel="noopener">صفحة CallMeBot ↗</a> واعملي الخطوات اللي فيها من موبايلك: تسجّلي رقمهم وتبعتيلهم الرسالة المكتوبة هناك.</li>
          <li>هيرد عليكي على الواتساب بكود (API Key). اكتبيه هنا تحت مع رقمك.</li>
          <li>احفظي ودوسي "رسالة تجربة" علشان تتأكدي إنها وصلت.</li>
        </ol>
        <form method="POST" action="{{ route('settings.whatsapp') }}" style="border-top:1px dashed var(--line);padding-top:14px">@csrf @method('PUT')
          <div class="pf-form">
            <label class="full" style="flex-direction:row;align-items:center;gap:10px;color:var(--ink);font-weight:600"><input type="hidden" name="wa_on" value="0"><input type="checkbox" name="wa_on" value="1" style="width:18px;height:18px;accent-color:var(--coral)" @checked(old('wa_on', $brand->wa_on))> ابعتيلي واتساب مع كل طلب جديد من اللينك</label>
            <label>رقم الواتساب بتاعك<input name="wa_phone" dir="ltr" value="{{ old('wa_phone', $brand->wa_phone ?: $user->phone) }}" placeholder="01xxxxxxxxx">@error('wa_phone')<span class="ferr">{{ $message }}</span>@enderror</label>
            <label>الكود (API Key)<input name="wa_key" dir="ltr" autocomplete="off" placeholder="{{ $brand->wa_key ? '•••••• متسجّل ✓' : 'الكود اللي وصلك' }}">@error('wa_key')<span class="ferr">{{ $message }}</span>@enderror</label>
          </div>
          @if ($brand->wa_last_at)
            <div class="wa-status {{ $brand->wa_last_error ? 'bad' : 'good' }}">{{ $brand->wa_last_error ? '⚠ آخر محاولة ('.$brand->wa_last_at->diffForHumans().'): '.$brand->wa_last_error : '✓ آخر رسالة اتبعتت '.$brand->wa_last_at->diffForHumans() }}</div>
          @endif
          <div class="pf-save" style="gap:8px"><button class="btn coral sm">حفظ</button>@if ($brand->wa_phone && $brand->wa_key)<button class="btn ghost sm" formaction="{{ route('settings.whatsapp.test') }}" formmethod="POST" name="_method" value="POST">📨 رسالة تجربة</button>@endif</div>
        </form>
      </div>
      @endif

      <div class="card" id="team"><h3>👭 فريق العمل <span class="tag" style="margin-inline-start:auto">{{ $team->count() }}</span></h3>
        <div class="team">
          @foreach ($team as $m)
            <div class="mv"><x-avatar :name="$m->name" :color="$brand->color" /><div style="min-width:0"><div class="t">{{ $m->name }}{{ $m->id === $user->id ? ' (إنتي)' : '' }}</div><div class="s" dir="ltr" style="text-align:right">{{ $m->email }}</div></div>
              <span class="q">@if ($m->isOwner())<span class="tag">صاحبة البراند</span>@elseif ($owner)<form method="POST" action="{{ route('settings.team.destroy', $m) }}" data-confirm="تشيلي {{ $m->name }} من الفريق؟ مش هتقدر تدخل تاني." data-yes="شيليها" class="inline">@csrf @method('DELETE')<button class="btn danger sm">شيل</button></form>@else<span class="tag">فريق</span>@endif</span></div>
          @endforeach
        </div>
        @if ($owner)
          <form method="POST" action="{{ route('settings.team.store') }}" style="margin-top:16px;border-top:1px dashed var(--line);padding-top:14px">@csrf
            <div class="sec-t">+ ضيفي حد للفريق</div>
            <div class="pf-form">
              <label>الاسم<input name="name" required></label>
              <label>الإيميل<input name="email" type="email" dir="ltr" required></label>
              <label>الموبايل (اختياري)<input name="phone" dir="ltr" placeholder="01xxxxxxxxx"></label>
              <label>باسورد مبدئي<input name="password" type="text" dir="ltr" minlength="8" required></label>
            </div>
            <div class="muted small" style="margin:8px 0">هتقدر تسجّل الطلبات وتعدّل المنتجات والمخزن، لكن مش هتقدر تعدّل بيانات البراند أو الفريق.</div>
            <button class="btn coral sm">إضافة</button>
          </form>
        @endif
      </div>

      @if ($owner)
        <div class="card"><div class="bubble" style="background:#F0EAFF;margin-bottom:14px">✨</div><h3>بيانات تجريبية</h3>
          <p class="muted" style="line-height:1.8">منتجات بمقاساتها ومخزنها، وعملاء وطلبات وهمية علشان تجربي كل حاجة. هتتضاف جنب بياناتك.</p>
          <form method="POST" action="{{ route('settings.demo') }}" data-confirm="هتتضاف منتجات وعملاء وطلبات تجريبية جنب بياناتك. تكمّلي؟" data-yes="ضيفيها">@csrf<button class="btn ghost">تحميل بيانات تجريبية</button></form></div>
      @endif
    </div>
  </div>
</x-layouts.app>
