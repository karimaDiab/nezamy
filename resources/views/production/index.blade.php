@php use App\Support\Nezamy; @endphp
<x-layouts.app title="التصنيع" tab="production">
  <x-page-hero icon="scissors" title="التصنيع" sub="اطلبي كمية من كل مقاس من الورشة، ولما القطع توصل بتدخل المخزن لوحدها" :stats="[
      ['label' => 'أوامر شغالة', 'value' => $counts['open'] ?? 0, 'icon' => 'scissors'],
      ['label' => 'قطع لسه في الورشة', 'value' => $pieces, 'icon' => 'layers'],
      ['label' => 'تكلفتها المتوقعة', 'value' => Nezamy::money($value), 'icon' => 'wallet'],
      ['label' => 'اتصنع الشهر ده', 'value' => $madeMonth.' قطعة', 'icon' => 'trend']]">
    <x-slot:actions><a class="btn white" href="{{ route('production.create') }}">+ أمر تصنيع</a></x-slot:actions>
  </x-page-hero>
  @if ($late)<div class="alert-bar"><div class="bubble">⏰</div><div class="grow"><b>{{ Nezamy::count($late, 'أمر متأخر', 'أوامر متأخرة') }}</b> عن ميعاد التسليم. كلّمي الورشة.</div></div>@endif
  <div class="filter-card"><div class="tabs">
    @foreach (Nezamy::PROD as $k => $s)
      <a class="tab {{ $status === $k ? 'on' : '' }}" style="--tb:{{ $s['bg'] }};--tc:{{ $s['c'] }}" href="{{ route('production.index', ['status' => $k === 'open' ? null : $k]) }}"><span class="d" style="background:{{ $s['c'] }}"></span>{{ $s['label'] }}<span class="c">{{ $counts[$k] ?? 0 }}</span></a>
    @endforeach
  </div></div>
  @if ($list->isEmpty())
    <div class="table-wrap"><div class="empty"><div class="e">✂️</div>{{ $status === 'open' ? 'مفيش تصنيع شغال دلوقتي' : 'مفيش أوامر هنا' }}
      @if ($status === 'open')<div style="margin-top:14px"><a class="btn coral" href="{{ route('production.create') }}">+ أمر تصنيع جديد</a></div>@endif</div></div>
  @else
    <div class="prod-grid">@foreach ($list as $p)@include('production.card', ['p' => $p])@endforeach</div>
  @endif
</x-layouts.app>
