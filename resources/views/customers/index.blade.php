@php use App\Support\Nezamy; @endphp
<x-layouts.app title="العملاء" tab="customers">
  <x-page-hero icon="users" title="العملاء" sub="كل عميل وطلباته ومشترياته في مكان واحد" :stats="[
      ['label' => 'عدد العملاء', 'value' => $all, 'icon' => 'users'],
      ['label' => 'اشتروا أكتر من مرة', 'value' => $repeat, 'icon' => 'repeat'],
      ['label' => 'أكتر مصدر', 'value' => $topSource ?: '—', 'icon' => 'mega'],
      ['label' => 'من محافظات', 'value' => $govs, 'icon' => 'pin']]">
    <x-slot:actions><a class="btn white" href="{{ route('customers.create') }}">+ عميل جديد</a></x-slot:actions>
  </x-page-hero>
  <div class="filter-card"><form class="search {{ $q ? 'has' : '' }}" method="GET"><x-icon name="search" :stroke="2" /><input name="q" placeholder="ابحثي بالاسم أو الموبايل" value="{{ $q }}"><a class="clr" href="{{ route('customers.index') }}">✕</a></form></div>
  <div class="table-wrap">
    @if ($customers->isEmpty())
      <div class="empty"><div class="e">💜</div>{{ $q ? 'مفيش عملاء بالاسم ده' : 'العملاء بيتضافوا أوتوماتيك مع أول طلب ليهم' }}</div>
    @else
      <table><thead><tr><th>العميل</th><th>المحافظة والعنوان</th><th>المصدر</th><th>الطلبات</th><th>اشترى بـ</th><th>مرتجعات</th><th></th></tr></thead><tbody>
        @foreach ($customers as $c)
          <tr><td><div class="who"><x-avatar :name="$c->name" /><div><div>{{ $c->name }}</div><div class="ph" dir="ltr" style="text-align:right">{{ $c->phone }}</div></div></div></td>
            <td>{{ $c->gov ?: '—' }}<div class="muted small">{{ $c->address }}</div></td>
            <td>@if($c->source)<span class="tag">{{ $c->source }}</span>@else<span class="muted">—</span>@endif</td>
            <td><a href="{{ route('orders.index', ['q' => $c->phone]) }}" style="font-weight:700;text-decoration:none">{{ $c->orders_count }}</a></td>
            <td>{{ Nezamy::money($spent[$c->id] ?? 0) }}</td>
            <td>@if($c->returned_count)<span class="badge" style="background:#FDE4E4;color:#E5484D">{{ $c->returned_count }}</span>@else<span class="muted">0</span>@endif</td>
            <td><div class="row-actions"><a class="btn ghost sm" href="{{ route('customers.edit', $c) }}">تعديل</a>
              @if (!$c->orders_count)<form method="POST" action="{{ route('customers.destroy', $c) }}" class="inline" data-confirm="العميل ده هيتحذف نهائي." data-yes="احذفي العميل">@csrf @method('DELETE')<button class="btn danger sm">🗑</button></form>@endif</div></td></tr>
        @endforeach
      </tbody></table>
    @endif
  </div>
  {{ $customers->links('partials.pager') }}
</x-layouts.app>
