<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\StockMove;
use App\Support\Nezamy;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * كل تغيير في المخزن بيعدي من هنا: بيعدّل رصيد المقاس ويسجّل حركة.
 * رصيد أي مقاس = مجموع حركاته، ودي القاعدة اللي الاختبارات بتتأكد منها.
 */
class StockService
{
    public function move(ProductVariant $variant, int $qty, string $type, ?string $note = null, ?Order $order = null, $at = null, ?int $productionId = null): void
    {
        if ($qty === 0) {
            return;
        }

        DB::transaction(function () use ($variant, $qty, $type, $note, $order, $at, $productionId) {
            ProductVariant::whereKey($variant->id)->lockForUpdate()->first();
            ProductVariant::whereKey($variant->id)->increment('stock', $qty);
            $variant->stock += $qty;

            StockMove::create([
                'brand_id' => $variant->product()->withoutGlobalScopes()->value('brand_id'),
                'product_variant_id' => $variant->id,
                'order_id' => $order?->id,
                'production_id' => $productionId,
                'user_id' => Auth::id(),
                'qty' => $qty,
                'type' => $type,
                'note' => $note,
                'created_at' => $at ?? now(),
            ]);
        });
    }

    /**
     * القطع المحجوزة لطلبات اللينك اللي لسه "جديد": مش بتتخصم من المخزن
     * غير لما الطلب يتأكد، بس مينفعش حد تاني ياخدها لحد ما تتأكد أو تتلغي.
     *
     * @return array<int,int> variant_id => عدد
     */
    public function reserved(int $brandId, ?array $variantIds = null, ?int $exceptOrder = null): array
    {
        return DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.brand_id', $brandId)->where('orders.status', 'new')->where('orders.channel', 'link')
            ->when($variantIds !== null, fn ($q) => $q->whereIn('order_items.product_variant_id', $variantIds))
            ->when($exceptOrder, fn ($q) => $q->where('orders.id', '!=', $exceptOrder))
            ->groupBy('order_items.product_variant_id')
            ->selectRaw('order_items.product_variant_id as vid, SUM(order_items.qty) as q')
            ->pluck('q', 'vid')->map(fn ($q) => (int) $q)->all();
    }

    /** القطع اللي اتخصمت فعلاً للطلب ده لحد دلوقتي، لكل مقاس */
    public function appliedFor(Order $order): array
    {
        if (! $order->exists) {
            return [];
        }

        return StockMove::withoutGlobalScopes()
            ->where('order_id', $order->id)
            ->selectRaw('product_variant_id, -SUM(qty) as q')
            ->groupBy('product_variant_id')
            ->pluck('q', 'product_variant_id')
            ->map(fn ($q) => (int) $q)
            ->filter()
            ->all();
    }

    /**
     * بيقارن اللي المفروض يكون خارج من المخزن للطلب (حسب حالته وأصنافه)
     * باللي اتخصم فعلاً، ويسجّل الفرق: خصم لو ناقص، ورجوع لو زيادة.
     */
    public function syncOrder(Order $order, ?string $why = null, $at = null, bool $release = false): void
    {
        DB::transaction(function () use ($order, $why, $at, $release) {
            $want = [];
            if (! $release && in_array($order->status, Nezamy::DEDUCT, true)) {
                foreach ($order->items()->get() as $item) {
                    $want[$item->product_variant_id] = ($want[$item->product_variant_id] ?? 0) + $item->qty;
                }
            }
            $had = $this->appliedFor($order);

            foreach (array_unique(array_merge(array_keys($want), array_keys($had))) as $vid) {
                $d = ($want[$vid] ?? 0) - ($had[$vid] ?? 0);
                if ($d === 0) {
                    continue;
                }
                $variant = ProductVariant::find($vid);
                if (! $variant) {
                    continue;
                }
                $reason = $why ?? ('طلب #'.$order->number.($d > 0 ? '' : match ($order->status) {
                    'returned' => ' — مرتجع',
                    'cancelled' => ' — اتلغى',
                    default => ' — اتعدّل',
                }));
                $this->move($variant, -$d, $d > 0 ? 'sale' : 'back', $reason, $order, $at);
            }
        });
    }
}
