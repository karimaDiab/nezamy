@php use App\Support\Nezamy; @endphp
<x-layouts.app title="الموردين" tab="suppliers">
  <x-page-hero icon="factory" title="الموردين" sub="القماش والورش والخامات: اشتريتي بكام، دفعتي كام، وفاضل عليكي كام" :stats="[
      ['label' => 'عدد الموردين', 'value' => $count, 'icon' => 'factory'],
      ['label' => 'عليكي للموردين', 'value' => Nezamy::money($owed), 'icon' => 'wallet'],
      ['label' => 'مشتريات وتصنيع الشهر ده', 'value' => Nezamy::money($bought), 'icon' => 'bag'],
      ['label' => 'دفعتي الشهر ده', 'value' => Nezamy::money($paid), 'icon' => 'trend']]">
    <x-slot:actions><a class="btn white" href="{{ route('suppliers.create') }}">+ مورد جديد</a></x-slot:actions>
  </x-page-hero>
  <div class="filter-card"><form class="search {{ $q ? 'has' : '' }}" method="GET"><x-icon name="search" :stroke="2" /><input name="q" placeholder="ابحثي بالاسم أو الموبايل أو النوع" value="{{ $q }}"><a class="clr" href="{{ route('suppliers.index') }}">✕</a></form></div>
  <div class="table-wrap">
    @if ($list->isEmpty())
      <div class="empty"><div class="e">🏭</div>{{ $q ? 'مفيش مورد بالاسم ده' : 'ضيفي الورشة اللي بتخيّطلك ومحل القماش، وسجّلي عليهم الفواتير والدفعات' }}
        @unless ($q)<div style="margin-top:14px"><a class="btn coral" href="{{ route('suppliers.create') }}">+ أول مورد</a></div>@endunless</div>
    @else
      <table><thead><tr><th>المورد</th><th>النوع</th><th>تصنيع شغال</th><th>عليكي له</th><th></th></tr></thead><tbody>
        @foreach ($list as $s)
          @php $b = $s->balance(); @endphp
          <tr onclick="location.href='{{ route('suppliers.show', $s) }}'" style="cursor:pointer">
            <td><div class="who"><x-avatar :name="$s->name" /><div><div><b>{{ $s->name }}</b></div>@if($s->phone)<div class="ph" dir="ltr" style="text-align:right">{{ $s->phone }}</div>@endif</div></div></td>
            <td><span class="tag">{{ $s->kind }}</span></td>
            <td>@if($s->open_count)<span class="badge" style="background:#E6EEFF;color:#3D7BF5">{{ $s->open_count }} أمر</span>@else<span class="muted">—</span>@endif</td>
            <td>@if ($b > 0)<b style="color:var(--red)">{{ Nezamy::money($b) }}</b>@elseif ($b < 0)<b style="color:var(--mint)">ليكي {{ Nezamy::money(-$b) }}</b>@else<span class="muted">خالص ✓</span>@endif</td>
            <td><div class="row-actions"><a class="btn ghost sm" href="{{ route('suppliers.show', $s) }}">الحساب</a></div></td></tr>
        @endforeach
      </tbody></table>
    @endif
  </div>
</x-layouts.app>
