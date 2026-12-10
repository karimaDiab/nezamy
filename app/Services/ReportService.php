<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Order;
use App\Models\Settlement;
use App\Models\SupplierEntry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * أرقام أي فترة: المبيعات بتتحسب بيوم التسليم (مش يوم الطلب)،
 * وتكلفة البضاعة من تكلفة القطعة وقت الطلب، فالمشتريات مش بتتحسب مرتين.
 */
class ReportService
{
    public const PERIODS = ['month' => 'الشهر ده', 'last' => 'الشهر اللي فات', '30' => 'آخر 30 يوم', 'year' => 'السنة دي', 'custom' => 'فترة تانية'];

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: string} */
    public function range(?string $p, ?string $from = null, ?string $to = null): array
    {
        $now = CarbonImmutable::now();
        $p = array_key_exists((string) $p, self::PERIODS) ? $p : 'month';

        return match ($p) {
            'last' => [$now->subMonthNoOverflow()->startOfMonth(), $now->subMonthNoOverflow()->endOfMonth(), $p],
            '30' => [$now->subDays(29)->startOfDay(), $now->endOfDay(), $p],
            'year' => [$now->startOfYear(), $now->endOfDay(), $p],
            'custom' => $this->custom($from, $to, $now),
            default => [$now->startOfMonth(), $now->endOfDay(), 'month'],
        };
    }

    private function custom(?string $from, ?string $to, CarbonImmutable $now): array
    {
        try {
            $a = CarbonImmutable::parse($from ?: $now->startOfMonth())->startOfDay();
            $b = CarbonImmutable::parse($to ?: $now)->endOfDay();
        } catch (\Throwable) {
            return [$now->startOfMonth(), $now->endOfDay(), 'month'];
        }
        if ($a->gt($b)) {
            [$a, $b] = [$b->startOfDay(), $a->endOfDay()];
        }
        if ($a->diffInDays($b) > 731) {
            $a = $b->subDays(731)->startOfDay();
        }

        return [$a, $b, 'custom'];
    }

    /** الطلبات اللي اتسلّمت في الفترة (ولسه حالتها اتسلّم) */
    public function delivered(CarbonImmutable $a, CarbonImmutable $b): Collection
    {
        return Order::with(['items.product', 'customer'])->where('status', 'delivered')
            ->whereHas('events', fn ($q) => $q->where('status', 'delivered')->whereBetween('created_at', [$a, $b]))
            ->with(['events' => fn ($q) => $q->where('status', 'delivered')])->get()
            ->each(fn ($o) => $o->setAttribute('delivered_at', $o->events->last()->created_at));
    }

    public function summary(CarbonImmutable $a, CarbonImmutable $b): array
    {
        $orders = $this->delivered($a, $b);
        $revenue = $orders->sum(fn ($o) => $o->subtotal() - $o->discount);
        $cogs = $orders->sum(fn ($o) => $o->items->sum(fn ($i) => $i->cost * $i->qty));
        $settled = Settlement::whereBetween('created_at', [$a, $b])->get();
        $fees = $settled->sum(fn ($s) => max(0, $s->fees()));
        $expenses = Expense::whereDate('on', '>=', $a->toDateString())->whereDate('on', '<=', $b->toDateString())->get();
        $exp = (float) $expenses->sum('amount');
        $gross = $revenue - $cogs;

        return [
            'orders' => $orders, 'expenses' => $expenses,
            'revenue' => $revenue, 'cogs' => $cogs, 'gross' => $gross, 'fees' => $fees, 'exp' => $exp,
            'net' => $gross - $fees - $exp,
            'margin' => $revenue > 0 ? (int) round(($gross - $fees - $exp) / $revenue * 100) : 0,
            'count' => $orders->count(),
            'pieces' => $orders->sum(fn ($o) => $o->pieces()),
            'aov' => $orders->count() ? $revenue / $orders->count() : 0,
            // فلوس دخلت وخرجت فعلاً
            'cashIn' => $settled->sum('received') + Order::with('items')->whereBetween('paid_at', [$a, $b])->get()->sum(fn ($o) => $o->total()),
            'cashOut' => $exp + SupplierEntry::where('type', 'payment')->whereDate('on', '>=', $a->toDateString())->whereDate('on', '<=', $b->toDateString())->sum('amount'),
        ];
    }

    public function full(CarbonImmutable $a, CarbonImmutable $b): array
    {
        $s = $this->summary($a, $b);
        $len = $a->diffInDays($b) + 1;
        $prev = $this->summary($a->subDays((int) ceil($len))->startOfDay(), $a->subSecond());
        $orders = $s['orders'];

        // المبيعات على أيام الفترة (أو شهور لو الفترة طويلة)
        $monthly = $len > 62;
        $key = fn ($d) => $monthly ? $d->format('Y-m') : $d->format('Y-m-d');
        $series = [];
        for ($d = $a; $d->lte($b); $d = $monthly ? $d->addMonthNoOverflow()->startOfMonth() : $d->addDay()) {
            $series[$key($d)] = ['label' => $monthly ? $d->translatedFormat('M') : $d->translatedFormat('j M'), 'v' => 0, 'n' => 0];
        }
        foreach ($orders as $o) {
            $k = $key($o->delivered_at);
            if (isset($series[$k])) {
                $series[$k]['v'] += $o->subtotal() - $o->discount;
                $series[$k]['n']++;
            }
        }

        $products = [];
        foreach ($orders as $o) {
            foreach ($o->items as $i) {
                $n = $i->product->name ?? 'منتج محذوف';
                $products[$n] ??= ['qty' => 0, 'rev' => 0, 'profit' => 0];
                $products[$n]['qty'] += $i->qty;
                $products[$n]['rev'] += $i->qty * $i->price;
                $products[$n]['profit'] += $i->qty * ($i->price - $i->cost);
            }
        }
        uasort($products, fn ($x, $y) => $y['rev'] <=> $x['rev']);

        $created = Order::with('customer')->whereBetween('created_at', [$a, $b])->get();
        $returned = Order::with('items.product')->where('status', 'returned')
            ->whereHas('events', fn ($q) => $q->where('status', 'returned')->whereBetween('created_at', [$a, $b]))->get();
        $retByProduct = [];
        foreach ($returned as $o) {
            foreach ($o->items as $i) {
                $n = $i->product->name ?? 'منتج محذوف';
                $retByProduct[$n] = ($retByProduct[$n] ?? 0) + $i->qty;
            }
        }
        arsort($retByProduct);
        $closed = $s['count'] + $returned->count();

        $byCat = $s['expenses']->groupBy('category')->map->sum('amount')->sortDesc()->all();

        return $s + [
            'prev' => $prev, 'series' => array_values($series), 'monthly' => $monthly,
            'products' => array_slice($products, 0, 8, true),
            'created' => $created->count(),
            'cancelled' => $created->where('status', 'cancelled')->count(),
            'returnedCount' => $returned->count(),
            'retRate' => $closed ? (int) round($returned->count() / $closed * 100) : 0,
            'retByProduct' => array_slice($retByProduct, 0, 5, true),
            'bySource' => $created->groupBy(fn ($o) => $o->channel === 'link' ? 'لينك الطلب' : ($o->customer->source ?: 'مش متسجل'))->map->count()->sortDesc()->take(6)->all(),
            'byGov' => $orders->groupBy(fn ($o) => $o->customer->gov ?: 'مش متسجل')->map->count()->sortDesc()->take(6)->all(),
            'byCat' => $byCat,
        ];
    }

    /** نسبة التغيير عن الفترة اللي قبلها */
    public static function delta(float $now, float $before): ?int
    {
        if (abs($before) < 0.01) {
            return null;
        }

        return (int) round(($now - $before) / abs($before) * 100);
    }
}
