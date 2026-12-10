<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\ProductService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class StockReservationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->owner->brand->update(['slug' => 'beit']);
        Auth::setUser($this->owner);
        $this->product = app(ProductService::class)->save(null, ['name' => 'فستان كتان', 'price' => 450, 'cost' => 250, 'sizes' => ['M'], 'colors' => ['بيج'], 'low_at' => 1], ['M|بيج' => 3])->load('variants');
        Auth::logout();
    }

    private function vid(): int
    {
        return $this->product->variants->first()->id;
    }

    private function shop(int $qty, string $phone)
    {
        return $this->post('/s/beit', ['name' => 'عميلة', 'phone' => $phone, 'gov' => 'الجيزة', 'address' => 'الدقي', 'items' => [['variant_id' => $this->vid(), 'qty' => $qty]]]);
    }

    private function left(): int
    {
        $res = $this->get('/s/beit');
        preg_match('#<script type="application/json" id="shopData">(.*?)</script>#s', $res->getContent(), $m);
        $d = json_decode($m[1], true);

        return $d['products'][0]['variants'][0]['left'];
    }

    private function stock(): int
    {
        return $this->product->variants->first()->fresh()->stock;
    }

    public function test_link_order_reserves_pieces_for_other_customers(): void
    {
        $this->shop(2, '01011111111')->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(3, $this->stock(), 'reserving does not touch real stock');
        $this->assertSame(1, $this->left());

        $this->shop(2, '01022222222')->assertSessionHasErrors(['items' => 'فستان كتان (M · بيج): فاضل 1 بس.']);
        $this->shop(1, '01022222222')->assertSessionHasNoErrors();
        $this->assertSame(0, $this->left());
        $this->shop(1, '01033333333')->assertSessionHasErrors('items');
        $this->assertSame(2, Order::withoutGlobalScopes()->count());
    }

    public function test_cancel_releases_and_confirm_does_not_double_count(): void
    {
        $this->shop(2, '01011111111');
        $this->shop(1, '01022222222');
        [$a, $b] = Order::withoutGlobalScopes()->orderBy('id')->get()->all();

        $this->actingAs($this->owner);
        $this->patch("/orders/{$a->id}/status", ['status' => 'cancelled']);
        Auth::logout();
        $this->assertSame(2, $this->left());

        $this->actingAs($this->owner);
        $this->patch("/orders/{$b->id}/status", ['status' => 'confirmed']);
        Auth::logout();
        $this->assertSame(2, $this->stock());
        $this->assertSame(2, $this->left(), 'confirmed order is deducted, not reserved too');
        $this->assertSame([], app(StockService::class)->reserved($this->owner->brand_id));
    }

    public function test_panel_sees_reserved_pieces(): void
    {
        $this->shop(2, '01011111111');
        $o = Order::withoutGlobalScopes()->first();
        $this->actingAs($this->owner);

        $this->get('/stock')->assertOk()->assertSee('محجوز 2')->assertSee('2 قطعة محجوزة');
        // في فورم طلب جديد المتاح 1، وفي الطلب نفسه القطع بتاعته متاحة له
        $this->get('/orders/create')->assertSee('"avail":1', false);
        $this->get("/orders/{$o->id}/edit")->assertSee('"avail":3', false)->assertSee('محجوزة للعميلة');
    }

    public function test_reservations_are_per_brand(): void
    {
        $this->shop(3, '01011111111');
        $other = User::factory()->create();
        $this->assertSame([], app(StockService::class)->reserved($other->brand_id));
        $this->assertSame([$this->vid() => 3], app(StockService::class)->reserved($this->owner->brand_id));
    }
}
