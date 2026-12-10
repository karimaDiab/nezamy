<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(private StockService $stock) {}

    /**
     * @param  array  $data  بيانات الطلب
     * @param  array<int, array{variant_id:int, qty:int, price:float}>  $items
     */
    public function save(?Order $order, array $data, array $items, $at = null, ?int $brandId = null): Order
    {
        return DB::transaction(function () use ($order, $data, $items, $at, $brandId) {
            $isNew = ! $order;
            $order ??= new Order;
            $oldStatus = $order->status;

            $order->fill($data);
            if ($isNew) {
                $brandId ??= Auth::user()?->brand_id;
                $brand = Brand::whereKey($brandId)->lockForUpdate()->first();
                $brand->increment('order_seq');
                $order->brand_id = $brand->id;
                $order->number = $brand->order_seq;
                if ($at) {
                    $order->created_at = $at;
                    $order->updated_at = $at;
                }
            }
            $order->save();

            $order->items()->delete();
            foreach ($items as $it) {
                $variant = ProductVariant::with('product')->findOrFail($it['variant_id']);
                $order->items()->create([
                    'product_id' => $variant->product_id,
                    'product_variant_id' => $variant->id,
                    'qty' => $it['qty'],
                    'price' => $it['price'],
                    'cost' => $variant->product->cost,
                ]);
            }

            if ($isNew || $oldStatus !== $order->status) {
                $order->events()->create(['status' => $order->status, 'user_id' => Auth::id(), 'created_at' => $at ?? now()]);
            }
            $this->stock->syncOrder($order, null, $at);

            return $order;
        });
    }

    /** $system: الحركة عملها النظام لوحده (زي الإلغاء التلقائي) مش حد من الفريق */
    public function moveTo(Order $order, string $status, $at = null, ?string $note = null, bool $system = false): void
    {
        DB::transaction(function () use ($order, $status, $at, $note, $system) {
            $order->status = $status;
            $order->save();
            $order->events()->create(['status' => $status, 'user_id' => $system ? null : Auth::id(), 'created_at' => $at ?? now(), 'note' => $note]);
            $this->stock->syncOrder($order, null, $at);
        });
    }

    public function delete(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $this->stock->syncOrder($order, 'طلب #'.$order->number.' — اتحذف', null, true);
            $order->delete();
        });
    }
}
