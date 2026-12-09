<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class ProductService
{
    public function __construct(private StockService $stock) {}

    /**
     * بيحفظ المنتج ومقاساته وألوانه. الكميات المكتوبة بتتسجل كحركة:
     * "رصيد أول المدة" للمنتج الجديد، و"جرد" للتعديل.
     * المقاس اللي اتشال وعليه طلبات بيتأرشف بدل ما يتمسح.
     *
     * @param  array<string,int>  $stock  مفتاحه "مقاس|لون"
     */
    public function save(?Product $product, array $data, array $stock, $at = null): Product
    {
        return DB::transaction(function () use ($product, $data, $stock, $at) {
            $isNew = ! $product;
            $product ??= new Product;
            $product->fill($data)->save();
            $product->load('variants');

            $S = $data['sizes'] ?: [''];
            $C = $data['colors'] ?: [''];
            $keys = [];
            foreach ($S as $z) {
                foreach ($C as $c) {
                    $keys[$z.'|'.$c] = [$z, $c];
                }
            }

            foreach ($product->variants as $v) {
                if (isset($keys[$v->size.'|'.$v->color])) {
                    continue;
                }
                if (! $v->archived && $v->stock) {
                    $this->stock->move($v, -$v->stock, 'adjust', 'اتشال من المنتج', null, $at);
                }
                if (OrderItem::where('product_variant_id', $v->id)->exists()) {
                    $v->update(['archived' => true]);
                } else {
                    $v->delete();
                }
            }

            foreach ($keys as $k => [$z, $c]) {
                $v = $product->variants->first(fn ($x) => $x->size === $z && $x->color === $c)
                    ?? $product->variants()->create(['size' => $z, 'color' => $c, 'stock' => 0]);
                if ($v->archived) {
                    $v->update(['archived' => false]);
                }
                $want = max(0, (int) ($stock[$k] ?? 0));
                $d = $want - $v->stock;
                if ($d !== 0) {
                    $this->stock->move($v, $d, $isNew ? 'in' : 'adjust', $isNew ? 'رصيد أول المدة' : 'تعديل من صفحة المنتج', null, $at);
                }
            }

            return $product->load('variants');
        });
    }
}
