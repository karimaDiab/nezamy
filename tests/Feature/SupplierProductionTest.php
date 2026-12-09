<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Production;
use App\Models\StockMove;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierProductionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
        $this->post('/products', ['name' => 'فستان', 'price' => 400, 'cost' => 200, 'sizes' => ['M', 'L'], 'colors' => 'أسود', 'stock' => ['M|أسود' => 2, 'L|أسود' => 0], 'low_at' => 3]);
    }

    private function supplier(string $kind = 'مصنع / ورشة'): Supplier
    {
        $this->post('/suppliers', ['name' => 'ورشة أم أحمد', 'phone' => '01112223334', 'kind' => $kind])->assertSessionHasNoErrors();

        return Supplier::latest('id')->first();
    }

    private function v(string $size): ProductVariant
    {
        return Product::first()->variants()->where('size', $size)->first();
    }

    private function assertLedger(): void
    {
        foreach (ProductVariant::all() as $v) {
            $this->assertSame($v->stock, (int) StockMove::where('product_variant_id', $v->id)->sum('qty'));
        }
    }

    public function test_supplier_account_tracks_invoices_and_payments(): void
    {
        $s = $this->supplier('قماش');
        $this->post("/suppliers/{$s->id}/entries", ['type' => 'purchase', 'amount' => 1000, 'paid' => 400, 'note' => 'كتان', 'on' => today()->toDateString()])->assertSessionHasNoErrors();
        $this->assertEquals(600, $s->fresh()->balance());
        $this->post("/suppliers/{$s->id}/entries", ['type' => 'payment', 'amount' => 600, 'on' => today()->toDateString()]);
        $this->assertEquals(0, $s->fresh()->balance());
        $this->post("/suppliers/{$s->id}/entries", ['type' => 'purchase', 'amount' => 100, 'paid' => 200, 'on' => today()->toDateString()])->assertSessionHasErrors('paid');
        $this->post("/suppliers/{$s->id}/entries", ['type' => 'payment', 'amount' => 50, 'on' => today()->addDay()->toDateString()])->assertSessionHasErrors('on');

        $this->get("/suppliers/{$s->id}")->assertOk()->assertSee('كتان');
        $this->get('/suppliers')->assertOk()->assertSee('ورشة أم أحمد');

        $e = $s->entries()->where('type', 'payment')->latest('id')->first();
        $this->delete("/suppliers/{$s->id}/entries/{$e->id}")->assertRedirect();
        $this->assertEquals(600, $s->fresh()->balance());

        $this->delete("/suppliers/{$s->id}")->assertRedirect();
        $this->assertNotNull($s->fresh(), 'supplier with entries is kept');
    }

    public function test_production_receive_adds_stock_and_charges_workshop(): void
    {
        $s = $this->supplier();
        $m = $this->v('M');
        $l = $this->v('L');
        $this->post('/production', ['product_id' => Product::first()->id, 'supplier_id' => $s->id, 'unit_cost' => 150, 'qty' => [$m->id => 10, $l->id => 5]])->assertRedirect();
        $p = Production::first();
        $this->assertSame([15, 'open'], [$p->load('items')->planned(), $p->status]);
        $this->assertSame(2, $m->fresh()->stock, 'creating an order does not touch stock');

        $this->post("/production/{$p->id}/receive", ['qty' => [$m->id => 6], 'update_cost' => 1])->assertSessionHasNoErrors();
        $this->assertSame(8, $m->fresh()->stock);
        $this->assertEquals(900, $s->fresh()->balance());
        $this->assertEquals(150, Product::first()->cost);
        $this->assertSame('open', $p->fresh()->status);

        $this->post("/production/{$p->id}/receive", ['qty' => [$m->id => 4, $l->id => 5]]);
        $p->refresh();
        $this->assertSame('done', $p->status);
        $this->assertSame([12, 5], [$m->fresh()->stock, $l->fresh()->stock]);
        $this->assertEquals(15 * 150, $s->fresh()->balance());
        $this->assertSame(15, (int) StockMove::where('production_id', $p->id)->where('type', 'make')->sum('qty'));
        $this->assertLedger();

        $this->post("/production/{$p->id}/receive", ['qty' => [$m->id => 1]])->assertStatus(422);
        $this->get("/production/{$p->id}")->assertOk()->assertSee('اتقفل');
    }

    public function test_production_close_and_cancel(): void
    {
        $m = $this->v('M');
        $this->post('/production', ['product_id' => Product::first()->id, 'qty' => [$m->id => 4]]);
        $a = Production::latest('id')->first();
        $this->patch("/production/{$a->id}/close");
        $this->assertSame('cancelled', $a->fresh()->status);

        $this->post('/production', ['product_id' => Product::first()->id, 'qty' => [$m->id => 4]]);
        $b = Production::latest('id')->first();
        $this->assertSame(2, $b->number);
        $this->post("/production/{$b->id}/receive", ['qty' => [$m->id => 1]]);
        $this->patch("/production/{$b->id}/close");
        $this->assertSame('done', $b->fresh()->status);

        $this->post('/production', ['product_id' => Product::first()->id, 'qty' => [$m->id => 0]])->assertSessionHasErrors('qty');
        $this->get('/production')->assertOk();
        $this->get('/production?status=done')->assertOk()->assertSee('#2');
    }

    public function test_stock_receive_can_be_billed_to_supplier(): void
    {
        $s = $this->supplier('بضاعة جاهزة');
        $m = $this->v('M');
        $this->post('/stock/in', ['product_id' => Product::first()->id, 'qty' => [$m->id => 5], 'supplier_id' => $s->id])->assertSessionHasErrors('amount');
        $this->post('/stock/in', ['product_id' => Product::first()->id, 'qty' => [$m->id => 5], 'supplier_id' => $s->id, 'amount' => 1250])->assertSessionHasNoErrors();
        $this->assertSame(7, $m->fresh()->stock);
        $this->assertEquals(1250, $s->fresh()->balance());
    }

    public function test_suppliers_and_production_are_isolated_between_brands(): void
    {
        $s = $this->supplier();
        $this->post('/production', ['product_id' => Product::first()->id, 'supplier_id' => $s->id, 'qty' => [$this->v('M')->id => 3]]);
        $p = Production::first();

        $this->actingAs(User::factory()->create());
        $this->get("/suppliers/{$s->id}")->assertNotFound();
        $this->get("/production/{$p->id}")->assertNotFound();
        $this->post("/suppliers/{$s->id}/entries", ['type' => 'payment', 'amount' => 5, 'on' => today()->toDateString()])->assertNotFound();
        $this->post("/production/{$p->id}/receive", ['qty' => [1 => 1]])->assertNotFound();
        $this->post('/production', ['product_id' => Product::withoutGlobalScopes()->first()->id, 'qty' => [1 => 1]])->assertNotFound();
        $this->assertSame(0, Supplier::count());
    }
}
