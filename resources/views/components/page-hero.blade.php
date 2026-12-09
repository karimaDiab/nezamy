@props(['icon' => 'box', 'title', 'sub' => '', 'stats' => []])
<div class="phero"><div class="ph-top"><div class="ph-ic"><x-icon :name="$icon" /></div>
  <div><h2>{{ $title }}</h2><div class="sub">{{ $sub }}</div></div>
  @isset($actions)<div class="ph-actions">{{ $actions }}</div>@endisset
</div></div>
<x-kpis :stats="$stats" />
