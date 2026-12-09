<x-layouts.shop :brand="$brand">
  <div class="done"><div class="done-check" style="background:var(--sun)">☕</div><h2>مش بنستقبل طلبات من هنا دلوقتي</h2>
    <p class="muted">{{ $brand->shop_note ?: 'ارجعيلنا قريب، أو ابعتيلنا على صفحاتنا.' }}</p></div>
</x-layouts.shop>
