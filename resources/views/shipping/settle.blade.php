@php use App\Support\Nezamy; $sum = $orders->sum(fn ($o) => $o->total()); @endphp
<x-layouts.app title="تسوية {{ $courier }}" tab="shipping">
  <x-page-hero icon="wallet" :title="'تسوية '.$courier" sub="علّمي الطلبات اللي الشركة حاسبتك عليها، واكتبي المبلغ اللي وصلك فعلاً" :stats="[
      ['label' => 'طلبات اتسلّمت ومتحاسبتش', 'value' => $orders->count(), 'icon' => 'box'],
      ['label' => 'المفروض يوصلك', 'value' => Nezamy::money($sum), 'icon' => 'wallet']]">
    <x-slot:actions><a class="btn white" href="{{ route('shipping.index') }}">← رجوع</a></x-slot:actions>
  </x-page-hero>

  <form method="POST" action="{{ route('shipping.settlements.store') }}" id="settleForm">
    @csrf <input type="hidden" name="courier" value="{{ $courier }}">
    @error('orders')<div class="flash err" style="margin-bottom:14px">{{ $message }}</div>@enderror
    <div class="table-wrap" style="margin-bottom:18px"><table><thead><tr><th style="width:44px"><input type="checkbox" id="stAll" checked aria-label="اختيار الكل"></th><th>رقم</th><th>العميل</th><th>البوليصة</th><th>اتسلّم</th><th>المبلغ</th></tr></thead><tbody>
      @foreach ($orders as $o)
        <tr><td><input type="checkbox" name="orders[]" value="{{ $o->id }}" data-amt="{{ $o->total() }}" @checked(old('orders') ? in_array($o->id, old('orders')) : true)></td>
          <td><a class="ono" href="{{ route('orders.edit', $o) }}">#{{ $o->number }}</a></td><td>{{ $o->customer->name }}<div class="muted small">{{ $o->customer->gov }}</div></td>
          <td dir="ltr" style="text-align:right">{{ $o->tracking ?: '—' }}</td><td class="muted small">{{ $o->updated_at->translatedFormat('j M') }}</td><td><b>{{ Nezamy::money($o->total()) }}</b></td></tr>
      @endforeach
    </tbody></table></div>
    <div class="card form settle-box">
      <div><div class="muted small">المفروض (<span id="stCount">{{ $orders->count() }}</span> طلب)</div><div class="big" id="stExpected" data-cur="{{ Nezamy::money(0) }}">{{ Nezamy::money($sum) }}</div></div>
      <label>المبلغ اللي وصلك فعلاً<input name="received" id="stReceived" type="number" step="0.01" min="0" inputmode="decimal" value="{{ old('received', $sum) }}" required>@error('received')<span class="ferr">{{ $message }}</span>@enderror</label>
      <div><div class="muted small">الشركة خصمت</div><div class="big" id="stFees" style="color:var(--red)">{{ Nezamy::money(0) }}</div></div>
      <label class="grow">ملاحظة (اختياري)<input name="note" value="{{ old('note') }}" maxlength="300" placeholder="مثلاً: اتحولت على البنك"></label>
      <button class="btn coral">سجّلي التسوية ✓</button>
    </div>
  </form>
</x-layouts.app>
