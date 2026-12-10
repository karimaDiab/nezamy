<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $orders = Order::with(['items.product', 'customer'])->get();
        $products = Product::with('variants')->get();

        if ($orders->isEmpty() && $products->isEmpty()) {
            return view('dashboard', ['welcome' => true]);
        }

        $active = $orders->where('status', '!=', 'cancelled');
        $delivered = $orders->where('status', 'delivered');
        $returned = $orders->where('status', 'returned');
        $shipping = $orders->where('status', 'shipping');
        $closed = $delivered->count() + $returned->count();

        $top = fn ($c) => $c->sortDesc()->take(5)->all();
        $byProduct = collect();
        foreach ($active as $o) {
            foreach ($o->items as $i) {
                $n = $i->product->name ?? 'منتج محذوف';
                $byProduct[$n] = ($byProduct[$n] ?? 0) + $i->qty;
            }
        }

        $need = $products->flatMap(fn ($p) => $p->activeVariants()->filter(fn ($v) => $p->levelOf($v) !== 'ok')->map(fn ($v) => ['p' => $p, 'v' => $v]))
            ->sortBy(fn ($x) => $x['v']->stock)->values();

        return view('dashboard', [
            'welcome' => false,
            'counts' => $orders->countBy('status')->all(),
            'today' => $orders->filter(fn ($o) => $o->created_at->isToday())->count(),
            'sales' => $delivered->sum(fn ($o) => $o->subtotal() - $o->discount),
            'profit' => app(\App\Services\ReportService::class)->summary(now()->toImmutable()->startOfMonth(), now()->toImmutable()->endOfDay())['net'],
            'withCourier' => $delivered->filter(fn ($o) => $o->moneyState() === 'courier')->sum(fn ($o) => $o->total()),
            'transitCod' => $shipping->filter(fn ($o) => $o->isCod())->sum(fn ($o) => $o->total()),
            'shippingCount' => $shipping->count(),
            'returnedCount' => $returned->count(),
            'closed' => $closed,
            'retRate' => $closed ? (int) round($returned->count() / $closed * 100) : 0,
            'customers' => Customer::count(),
            'repeat' => $active->countBy('customer_id')->filter(fn ($n) => $n > 1)->count(),
            'topProducts' => $top($byProduct),
            'bySource' => $top($active->countBy(fn ($o) => $o->customer->source ?: 'غير محدد')),
            'byGov' => $top($active->countBy(fn ($o) => $o->customer->gov ?: 'غير محدد')),
            'need' => $need,
        ]);
    }
}
