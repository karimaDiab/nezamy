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
