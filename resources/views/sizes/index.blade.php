@php
  $TINTS = [['#FFE7E0', '#FF6B4A'], ['#F0EAFF', '#8B5CF6'], ['#DDF5EC', '#1FAA7C'], ['#E6EEFF', '#3D7BF5'], ['#FFF1D6', '#E0900C'], ['#FFE4F0', '#E0457B']];
  $first = fn ($a) => array_key_first($a) ?? '—';
@endphp
<x-layouts.app title="المقاسات" tab="sizes">
  <x-page-hero icon="ruler" title="المقاسات" sub="مجموعات المقاسات وجدول القياسات اللي بتبعتيه للعميلة" :stats="[
      ['label' => 'مجموعات المقاسات', 'value' => $sets->count(), 'icon' => 'ruler'],
      ['label' => 'أكتر مقاس بيتباع', 'value' => $first($sold), 'icon' => 'star'],
      ['label' => 'أكتر مقاس بيرجع', 'value' => $first($ret), 'icon' => 'repeat', 'color' => ['#E5484D', '#FDE4E4']],
      ['label' => 'منتجات بمقاسات', 'value' => $withSizes, 'icon' => 'box']]">
    <x-slot:actions><a class="btn white" href="{{ route('sizes.create') }}">+ مجموعة مقاسات</a></x-slot:actions>
  </x-page-hero>

  <div class="sz-grid">
    @foreach ($sets as $k => $z)
      @php
        [$bg, $c] = $TINTS[$k % count($TINTS)];
        $txt = '📏 جدول مقاسات '.$z->name." (بالسنتيمتر)\n".collect($z->sizes)->map(fn ($x) => '• '.$x.': '.collect($z->measures)->map(fn ($m) => $m.' '.($z->value($x, $m) ?? '—'))->implode(' · '))->implode("\n")."\n\nابعتيلي قياسك وأنا أقولك المقاس المظبوط 💜";
      @endphp
      <div class="szcard">
        <div class="sz-top"><div class="bubble" style="width:46px;height:46px;background:{{ $bg }};color:{{ $c }}"><x-icon name="ruler" :size="24" /></div>
          <div style="min-width:0"><div class="pn">{{ $z->name }}</div><div class="muted small">{{ $z->products_count ? \App\Support\Nezamy::count($z->products_count, 'منتج', 'منتجات').' بيستخدمها' : 'مش مستخدمة في منتجات لسه' }}</div></div></div>
        <div class="sz-chips">@foreach ($z->sizes as $x)<span class="sz">{{ $x }}</span>@endforeach</div>
        @if (count($z->measures ?? []))
          <div style="overflow-x:auto"><table class="chart"><thead><tr><th>المقاس</th>@foreach ($z->measures as $m)<th>{{ $m }}</th>@endforeach</tr></thead>
            <tbody>@foreach ($z->sizes as $x)<tr><th>{{ $x }}</th>@foreach ($z->measures as $m)<td>{!! e($z->value($x, $m)) ?: '<span class="muted">—</span>' !!}</td>@endforeach</tr>@endforeach</tbody></table></div>
          <div class="muted small" style="margin-top:8px">القياسات بالسنتيمتر</div>
        @else
          <div class="muted small">مفيش جدول قياسات — ضيفيه من "تعديل" علشان تبعتيه للعميلة.</div>
        @endif
        <div class="acts">
          <a class="btn ghost sm" href="{{ route('sizes.edit', $z) }}">تعديل</a>
          @if (count($z->measures ?? []))<button type="button" class="btn ghost sm" data-copy="{{ $txt }}">📋 نسخ للواتساب</button>@endif
          <form method="POST" action="{{ route('sizes.destroy', $z) }}" data-confirm="تمسحي مجموعة «{{ $z->name }}»؟" data-yes="امسحي">@csrf @method('DELETE')<button class="btn danger sm">🗑</button></form>
        </div>
      </div>
    @endforeach
    <a class="addcard" style="min-height:240px;text-decoration:none" href="{{ route('sizes.create') }}"><div><span class="plus">＋</span>مجموعة مقاسات جديدة<div class="small" style="font-weight:400;margin-top:4px">فساتين، بناطيل، أحذية، أطفال…</div></div></a>
  </div>

  <div class="grid3" style="margin-top:18px">
    <div class="card"><h3>🧭 ساعدي العميلة تختار مقاسها</h3>
      @if ($charted->isNotEmpty())
        <script type="application/json" id="helperData">{!! json_encode($helper, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
        <div class="form">
          <label>المجموعة<select id="hlSet">@foreach ($charted as $z)<option value="{{ $z->id }}">{{ $z->name }}</option>@endforeach</select></label>
          <label>القياس<select id="hlMeas"></select></label>
          <label class="full">قياس العميلة بالسنتيمتر<input type="number" min="0" id="hlVal" placeholder="مثلاً 98"></label>
        </div>
        <div class="hl-out" id="hlOut"></div>
      @else
        <div class="muted small" style="line-height:1.8">ضيفي جدول قياسات لأي مجموعة، وهنا هتكتبي قياس العميلة ويطلعلك مقاسها على طول.</div>
      @endif
    </div>
    <div class="card"><h3>🔥 المقاسات الأكتر مبيعاً</h3>@include('partials.bars', ['rows' => $sold, 'color' => 'linear-gradient(270deg,#FF6B4A,#FFB36B)'])</div>
    <div class="card"><h3>↩️ المرتجعات حسب المقاس</h3>@include('partials.bars', ['rows' => $ret, 'color' => 'linear-gradient(270deg,#E5484D,#FF9EA1)'])
      @if ($ret)<div class="hint" style="margin-top:12px">💡 لو مقاس بيرجع كتير، ابعتي جدول القياسات للعميلة قبل ما تأكدي الطلب.</div>@endif</div>
  </div>
</x-layouts.app>
