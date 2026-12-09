@foreach ($order->nextStatuses() as $n)
  @php $bad = in_array($n, ['cancelled', 'returned']); $s = \App\Support\Nezamy::STATUSES[$n]; @endphp
  <form method="POST" action="{{ route('orders.status', $order) }}" class="inline" @if($n === 'shipping') data-ship="{{ $order->number }}" data-courier="{{ $order->courier }}" data-tracking="{{ $order->tracking }}" @endif @if($bad) data-confirm="طلب #{{ $order->number }} هيبقى «{{ $s['label'] }}»{{ in_array($order->status, \App\Support\Nezamy::DEDUCT) ? '، والقطع هترجع المخزن' : '' }}." data-yes="أيوه، {{ $s['label'] }}" @endif>
    @csrf @method('PATCH')<input type="hidden" name="status" value="{{ $n }}">
    <button class="btn sm {{ $bad ? 'danger' : 'tint' }}" style="--c:{{ $s['c'] }}" @isset($stop) onclick="event.stopPropagation()" @endisset>{{ $bad ? '' : '← ' }}{{ $s['label'] }}</button>
  </form>
@endforeach
