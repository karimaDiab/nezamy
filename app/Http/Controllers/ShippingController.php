<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Settlement;
use App\Support\Nezamy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * الشحن والتحصيل: الطلبات اللي في الطريق، الفلوس اللي مع شركات الشحن،
 * التحويلات اللي مستنية تأكيد، وتسويات شركات الشحن.
 */
class ShippingController extends Controller
{
    public function index(): View
    {
        $orders = Order::with(['items', 'customer'])->whereNotIn('status', ['cancelled'])->latest('id')->get();
        $cod = fn ($o) => $o->isCod();

        $transit = $orders->where('status', 'shipping');
        $atCourier = $orders->filter(fn ($o) => $o->moneyState() === 'courier');
        $awaiting = $orders->filter(fn ($o) => $o->moneyState() === 'awaiting' && $o->status !== 'new');
        $ready = $orders->where('status', 'prepared');

        $names = $orders->pluck('courier')->filter()->unique()->sortBy(fn ($c) => array_search($c, Nezamy::COURIERS) === false ? 99 : array_search($c, Nezamy::COURIERS));
        $couriers = $names->map(function ($name) use ($orders) {
            $mine = $orders->where('courier', $name);
            $done = $mine->whereIn('status', ['delivered', 'returned']);
            $due = $mine->filter(fn ($o) => $o->moneyState() === 'courier');

            return [
                'name' => $name,
                'transit' => $mine->where('status', 'shipping')->count(),
                'due' => $due->count(),
                'dueAmount' => $due->sum(fn ($o) => $o->total()),
                'returned' => $mine->where('status', 'returned')->count(),
                'rate' => $done->count() ? (int) round($mine->where('status', 'delivered')->count() / $done->count() * 100) : null,
            ];
        })->values();

        $settlements = Settlement::withCount('orders')->with('user')->latest('id')->limit(12)->get();
        $month = Settlement::where('created_at', '>=', now()->startOfMonth())->sum('received')
            + $orders->filter(fn ($o) => $o->paid_at && $o->paid_at->gte(now()->startOfMonth()))->sum(fn ($o) => $o->total());

        return view('shipping.index', [
            'transit' => $transit, 'atCourier' => $atCourier, 'awaiting' => $awaiting, 'ready' => $ready,
            'couriers' => $couriers, 'settlements' => $settlements,
            'transitCod' => $transit->filter($cod)->sum(fn ($o) => $o->total()),
            'atCourierAmount' => $atCourier->sum(fn ($o) => $o->total()),
            'awaitingAmount' => $awaiting->sum(fn ($o) => $o->total()),
            'month' => $month,
        ]);
    }

    public function settleForm(string $courier): View|RedirectResponse
    {
        $orders = $this->unsettled($courier)->get();
        if ($orders->isEmpty()) {
            return redirect()->route('shipping.index')->with('ok', "مفيش فلوس مستنياكي عند {$courier} ✓");
        }

        return view('shipping.settle', compact('courier', 'orders'));
    }

    public function settle(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'courier' => ['required', 'string', 'max:60'],
            'orders' => ['required', 'array', 'min:1'],
            'orders.*' => ['integer'],
            'received' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'note' => ['nullable', 'string', 'max:300'],
        ], ['orders.required' => 'اختاري طلب واحد على الأقل.']);

        $settlement = DB::transaction(function () use ($v, $request) {
            $orders = $this->unsettled($v['courier'])->whereIn('id', $v['orders'])->lockForUpdate()->get();
            if ($orders->count() !== count(array_unique($v['orders']))) {
                throw ValidationException::withMessages(['orders' => 'فيه طلب اتسوّى قبل كده أو مش تبع الشركة دي، حدّثي الصفحة.']);
            }
            $s = Settlement::create([
                'courier' => $v['courier'], 'expected' => $orders->sum(fn ($o) => $o->total()),
                'received' => $v['received'], 'note' => $v['note'] ?? null, 'user_id' => $request->user()->id,
            ]);
            Order::whereIn('id', $orders->pluck('id'))->update(['settlement_id' => $s->id]);

            return $s;
        });

        $msg = 'اتسجّل استلام '.Nezamy::money($settlement->received).' من '.$settlement->courier.' ✓';
        if ($settlement->fees() > 0) {
            $msg .= ' (خصموا '.Nezamy::money($settlement->fees()).')';
        }

        return redirect()->route('shipping.index')->with('ok', $msg);
    }

    public function destroySettlement(Settlement $settlement): RedirectResponse
    {
        DB::transaction(function () use ($settlement) {
            $settlement->orders()->update(['settlement_id' => null]);
            $settlement->delete();
        });

        return redirect()->route('shipping.index')->with('ok', 'التسوية اتلغت والطلبات رجعت "مع شركة الشحن"');
    }

    public function paid(Request $request, Order $order): RedirectResponse
    {
        abort_if($order->isCod(), 422);
        $order->paid_at = $order->paid_at ? null : now();
        $order->save();

        return back()->with('ok', $order->paid_at ? "فلوس طلب #{$order->number} وصلت ✓" : "طلب #{$order->number} رجع مستني التحويل");
    }

    public function print(Request $request): View
    {
        $request->validate(['ids' => ['nullable', 'array'], 'ids.*' => ['integer'], 'status' => ['nullable', Rule::in(array_keys(Nezamy::STATUSES))]]);
        $q = Order::with(['items.product', 'items.variant', 'customer'])->orderBy('number');
        $request->ids ? $q->whereIn('id', $request->ids) : $q->where('status', $request->status ?? 'prepared');
        $orders = $q->get();

        return view('shipping.print', ['orders' => $orders, 'brand' => $request->user()->brand]);
    }

    private function unsettled(string $courier)
    {
        return Order::with(['items', 'customer'])->where('courier', $courier)->where('status', 'delivered')
            ->whereNull('settlement_id')->where(fn ($q) => $q->whereNull('payment')->orWhere('payment', Nezamy::COD))->orderBy('number');
    }
}
