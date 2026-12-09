<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Product;
use App\Models\Production;
use App\Models\SupplierEntry;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * أوامر التصنيع: بنطلب كمية من كل مقاس من ورشة، ولما القطع توصل
 * بتدخل المخزن (حركة "من التصنيع") وتكلفتها بتتسجل على حساب الورشة.
 */
class ProductionService
{
    public function __construct(private StockService $stock) {}

    /** @param array<int,int> $qty variant_id => عدد */
    public function create(Product $product, array $data, array $qty, $at = null): Production
    {
        $qty = $this->clean($product, $qty);
        if (! $qty) {
            throw ValidationException::withMessages(['qty' => 'اكتبي كمية لمقاس واحد على الأقل.']);
        }

        return DB::transaction(function () use ($product, $data, $qty, $at) {
            Brand::whereKey($product->brand_id)->lockForUpdate()->first();
            $p = new Production($data + ['user_id' => Auth::id()]);
            $p->product_id = $product->id;
            $p->status = 'open';
            $p->brand_id = $product->brand_id;
            $p->number = (int) Production::withoutGlobalScopes()->where('brand_id', $product->brand_id)->max('number') + 1;
            if ($at) {
                $p->created_at = $p->updated_at = $at;
            }
            $p->save();
            foreach ($qty as $vid => $n) {
                $p->items()->create(['product_variant_id' => $vid, 'qty' => $n]);
            }

            return $p->load('items');
        });
    }

    /** @param array<int,int> $qty variant_id => اللي وصل */
    public function receive(Production $p, array $qty, bool $updateCost = true, ?string $note = null, $at = null): int
    {
        abort_unless($p->status === 'open', 422);
        $p->load(['items.variant', 'product']);
        $total = 0;

        DB::transaction(function () use ($p, $qty, $note, $at, &$total) {
            foreach ($p->items as $item) {
                $n = (int) ($qty[$item->product_variant_id] ?? 0);
                if ($n <= 0) {
                    continue;
                }
                $item->increment('received', $n);
                $this->stock->move($item->variant, $n, 'make', trim("تصنيع #{$p->number} ".($note ?? '')), null, $at, $p->id);
                $total += $n;
            }
            if (! $total) {
                throw ValidationException::withMessages(['qty' => 'اكتبي عدد القطع اللي وصلت.']);
            }
            if ($p->supplier_id && $p->unit_cost > 0) {
                SupplierEntry::create([
                    'supplier_id' => $p->supplier_id, 'production_id' => $p->id, 'user_id' => Auth::id(), 'type' => 'production',
                    'amount' => round($total * $p->unit_cost, 2), 'note' => "استلام {$total} قطعة — تصنيع #{$p->number} ({$p->product->name})",
                    'on' => ($at ?? now())->toDateString(),
                ]);
            }
            $p->load('items');
            if ($p->items->every(fn ($i) => $i->received >= $i->qty)) {
                $p->status = 'done';
                $p->closed_at = $at ?? now();
            }
            $p->save();
        });

        if ($updateCost && $p->unit_cost > 0) {
            $p->product->forceFill(['cost' => $p->unit_cost])->save();
        }

        return $total;
    }

    public function close(Production $p): void
    {
        abort_unless($p->status === 'open', 422);
        $p->load('items');
        $p->status = $p->received() > 0 ? 'done' : 'cancelled';
        $p->closed_at = now();
        $p->save();
    }

    private function clean(Product $product, array $qty): array
    {
        $ok = $product->variants()->where('archived', false)->pluck('id')->all();
        $out = [];
        foreach ($qty as $vid => $n) {
            $n = (int) $n;
            if ($n > 0 && in_array((int) $vid, $ok, true)) {
                $out[(int) $vid] = $n;
            }
        }

        return $out;
    }
}
