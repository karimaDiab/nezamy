<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMove;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function product(array $stock = ['M|أسود' => 5, 'L|أسود' => 2]): Product
    {
        $this->post('/products', [
            'name' => 'فستان', 'code' => 'DR', 'price' => 400, 'cost' => 200,
            'sizes' => ['M', 'L'], 'colors' => 'أسود', 'stock' => $stock, 'low_at' => 3,
        ])->assertRedirect('/products');

        return Product::with('variants')->latest('id')->first();
    }

    private function variant(Product $p, string $size): ProductVariant
    {
        return $p->variants()->where('size', $size)->first();
    }

    private function order(ProductVariant $v, int $qty, string $status = 'new'): Order
    {
        $this->post('/orders', [
            'customer_id' => 'new', 'new_name' => 'منى', 'new_phone' => '01012345678',
            'items' => [['variant_id' => $v->id, 'qty' => $qty, 'price' => 400]],
            'status' => $status, 'shipping' => 50,
        ])->assertRedirect()->assertSessionHasNoErrors();

        return Order::latest('id')->first();
    }

    private function assertLedger(): void
    {
        foreach (ProductVariant::all() as $v) {
            $this->assertSame($v->stock, (int) StockMove::where('product_variant_id', $v->id)->sum('qty'), 'stock != sum of moves');
        }
    }

    public function test_product_creates_variants_with_opening_stock(): void
    {
        $p = $this->product();
        $this->assertCount(2, $p->variants);
        $this->assertSame(5, $this->variant($p, 'M')->stock);
        $this->assertSame('in', StockMove::first()->type);
        $this->assertLedger();
    }

    public function test_order_lifecycle_moves_stock(): void
    {
        $m = $this->variant($this->product(), 'M');

        $o = $this->order($m, 2);
        $this->assertSame(1001, $o->number);
        $this->assertSame(5, $m->fresh()->stock, 'new orders do not deduct');

        $this->patch("/orders/{$o->id}/status", ['status' => 'confirmed'])->assertRedirect();
        $this->assertSame(3, $m->fresh()->stock);

        $this->patch("/orders/{$o->id}/status", ['status' => 'prepared']);
        $this->patch("/orders/{$o->id}/status", ['status' => 'shipping', 'courier' => 'بوسطة']);
        $this->assertSame(3, $m->fresh()->stock, 'no double deduction');

        $this->patch("/orders/{$o->id}/status", ['status' => 'returned']);
        $this->assertSame(5, $m->fresh()->stock, 'return puts it back');
        $this->assertSame(['new', 'confirmed', 'prepared', 'shipping', 'returned'], $o->events()->orderBy('id')->pluck('status')->all());
        $this->assertLedger();
    }

    public function test_invalid_status_jump_is_rejected(): void
    {
        $o = $this->order($this->variant($this->product(), 'M'), 1);
        $this->patch("/orders/{$o->id}/status", ['status' => 'delivered'])->assertSessionHasErrors('status');
    }

    public function test_cancel_and_delete_restore_stock(): void
    {
        $m = $this->variant($this->product(), 'M');
        $a = $this->order($m, 1, 'confirmed');
        $b = $this->order($m, 2, 'confirmed');
        $this->assertSame(1002, $b->number);
        $this->assertSame(2, $m->fresh()->stock);

        $this->patch("/orders/{$a->id}/status", ['status' => 'cancelled']);
        $this->assertSame(3, $m->fresh()->stock);

        $this->delete("/orders/{$b->id}")->assertRedirect();
        $this->assertSame(5, $m->fresh()->stock);
        $this->assertSame(1, Customer::count(), 'same phone = same customer');
        $this->assertLedger();
    }

    public function test_editing_order_items_rebalances_stock(): void
    {
        $p = $this->product();
        $m = $this->variant($p, 'M');
        $l = $this->variant($p, 'L');
        $o = $this->order($m, 2, 'confirmed');

        $this->put("/orders/{$o->id}", [
            'customer_id' => $o->customer_id, 'status' => 'confirmed',
            'items' => [['variant_id' => $l->id, 'qty' => 1, 'price' => 400], ['variant_id' => $m->id, 'qty' => 1, 'price' => 400]],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(4, $m->fresh()->stock);
        $this->assertSame(1, $l->fresh()->stock);
        $this->assertLedger();
    }

    public function test_removed_size_is_archived_when_used_in_orders(): void
    {
        $p = $this->product();
        $l = $this->variant($p, 'L');
        $this->order($l, 1, 'confirmed');

        $this->put("/products/{$p->id}", [
            'name' => 'فستان', 'price' => 400, 'cost' => 200, 'sizes' => ['M'], 'colors' => 'أسود', 'stock' => ['M|أسود' => 5], 'low_at' => 3,
        ])->assertRedirect('/products');

        $l->refresh();
        $this->assertTrue((bool) $l->archived);
        $this->assertSame(0, $l->stock);
        $this->assertLedger();
    }

    public function test_receive_and_count(): void
    {
        $p = $this->product();
        $m = $this->variant($p, 'M');
        $l = $this->variant($p, 'L');

        $this->post('/stock/in', ['product_id' => $p->id, 'qty' => [$m->id => 4], 'note' => 'فاتورة 1'])->assertRedirect('/stock');
        $this->assertSame(9, $m->fresh()->stock);

        $this->post('/stock/count', ['product_id' => $p->id, 'qty' => [$m->id => 7, $l->id => 2]])->assertRedirect('/stock');
        $this->assertSame(7, $m->fresh()->stock);
        $this->assertSame(1, StockMove::where('type', 'adjust')->count(), 'unchanged sizes make no move');
        $this->assertLedger();
    }

    public function test_cannot_order_a_variant_from_another_brand(): void
    {
        $p = $this->product();
        $this->actingAs(User::factory()->create());
        $this->post('/orders', [
            'customer_id' => 'new', 'new_name' => 'x', 'new_phone' => '01000000001', 'status' => 'new',
            'items' => [['variant_id' => $p->variants->first()->id, 'qty' => 1, 'price' => 1]],
        ])->assertSessionHasErrors('items');
    }
}
