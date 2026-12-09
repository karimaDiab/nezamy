<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMove;
use App\Models\User;
use App\Services\ProductService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ShopLinkTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->owner->brand->update(['name' => 'بيت الفساتين', 'slug' => 'beit', 'ship_near' => 40, 'ship_far' => 65]);
        Auth::setUser($this->owner);
        $this->product = app(ProductService::class)->save(null, ['name' => 'فستان كتان', 'price' => 450, 'cost' => 250, 'sizes' => ['M', 'L'], 'colors' => ['بيج'], 'low_at' => 3], ['M|بيج' => 3, 'L|بيج' => 0])->load('variants');
        Auth::logout();
    }

    private function variant(string $size)
    {
        return $this->product->variants->firstWhere('size', $size);
    }

    private function order(array $over = []): \Illuminate\Testing\TestResponse
    {
        return $this->post('/s/beit', array_merge([
            'name' => 'منى أحمد', 'phone' => '01012345678', 'gov' => 'الجيزة', 'address' => 'الدقي',
            'items' => [['variant_id' => $this->variant('M')->id, 'qty' => 2]],
        ], $over));
    }

    public function test_guest_sees_the_brand_page_with_products(): void
    {
        $this->get('/s/beit')->assertOk()->assertSee('بيت الفساتين')->assertSee('فستان كتان');
        $this->get('/s/nothing-here')->assertNotFound();
    }

    public function test_customer_places_an_order_from_the_link(): void
    {
        $res = $this->order(['price' => 1]);
        $order = Order::withoutGlobalScopes()->first();
        $res->assertRedirect();
        $this->assertStringContainsString('/s/beit/done/'.$order->number, $res->headers->get('Location'));

        $this->assertSame('new', $order->status);
        $this->assertSame('link', $order->channel);
        $this->assertSame($this->owner->brand_id, $order->brand_id);
        $this->assertEquals(40, $order->shipping, 'Giza ships at the near rate');
        $this->assertEquals(450, $order->items->first()->price, 'price comes from the product, not the page');
        $this->assertSame(3, $this->variant('M')->fresh()->stock, 'new orders do not touch stock');
        $this->assertSame(0, StockMove::withoutGlobalScopes()->where('type', 'sale')->count());

        $c = Customer::withoutGlobalScopes()->first();
        $this->assertSame('الموقع', $c->source);
        $this->assertSame($this->owner->brand_id, $c->brand_id);

        $this->get($res->headers->get('Location'))->assertOk()->assertSee('#'.$order->number);
        $this->get('/s/beit/done/'.$order->number)->assertForbidden();
    }

    public function test_order_shows_up_in_the_panel_and_flows_normally(): void
    {
        $this->order();
        $order = Order::withoutGlobalScopes()->first();

        $this->actingAs($this->owner);
        $this->get('/orders')->assertOk()->assertSee('🔗 لينك');
        $this->get('/dashboard')->assertSee('nav-n', false);
        $this->patch("/orders/{$order->id}/status", ['status' => 'confirmed'])->assertRedirect();
        $this->assertSame(1, $this->variant('M')->fresh()->stock);
    }

    public function test_cannot_order_more_than_in_stock_or_sold_out_sizes(): void
    {
        $this->order(['items' => [['variant_id' => $this->variant('M')->id, 'qty' => 4]]])->assertSessionHasErrors('items');
        $this->order(['items' => [['variant_id' => $this->variant('L')->id, 'qty' => 1]]])->assertSessionHasErrors('items');
        // نفس المقاس مرتين في الطلب بيتجمع
        $this->order(['items' => [['variant_id' => $this->variant('M')->id, 'qty' => 2], ['variant_id' => $this->variant('M')->id, 'qty' => 2]]])->assertSessionHasErrors('items');
        $this->assertSame(0, Order::withoutGlobalScopes()->count());
    }

    public function test_cannot_order_another_brands_product(): void
    {
        $other = User::factory()->create();
        Auth::setUser($other);
        $p = app(ProductService::class)->save(null, ['name' => 'شنطة', 'price' => 300, 'cost' => 100, 'sizes' => [], 'colors' => [], 'low_at' => 3], ['|' => 5])->load('variants');
        Auth::logout();

        $this->order(['items' => [['variant_id' => $p->variants->first()->id, 'qty' => 1]]])->assertSessionHasErrors('items');
    }

    public function test_returning_customer_is_matched_by_phone_within_the_brand(): void
    {
        $this->order();
        $this->order(['name' => 'منى', 'gov' => 'أسوان', 'address' => 'شارع النيل', 'items' => [['variant_id' => $this->variant('M')->id, 'qty' => 1]]]);
        $this->assertSame(1, Customer::withoutGlobalScopes()->count());
        $this->assertEquals(65, Order::withoutGlobalScopes()->latest('id')->first()->shipping);
        $this->assertSame([1001, 1002], Order::withoutGlobalScopes()->orderBy('id')->pluck('number')->all());
    }

    public function test_bad_input_and_bots_are_rejected(): void
    {
        $this->order(['phone' => '123'])->assertSessionHasErrors('phone');
        $this->order(['website' => 'http://spam'])->assertSessionHasErrors('website');
        $this->assertSame(0, Order::withoutGlobalScopes()->count());
    }

    public function test_closed_link_takes_no_orders(): void
    {
        $this->owner->brand->update(['shop_open' => false]);
        $this->get('/s/beit')->assertOk()->assertSee('مش بنستقبل طلبات');
        $this->order()->assertNotFound();
    }

    public function test_owner_manages_the_link_settings(): void
    {
        $staff = User::factory()->staff()->create(['brand_id' => $this->owner->brand_id]);
        $data = ['slug' => 'beit-elfasatin', 'shop_open' => '1', 'ship_near' => 45, 'ship_far' => 80, 'shop_note' => 'التوصيل في 3 أيام'];

        $this->actingAs($staff)->put('/settings/shop', $data)->assertForbidden();
        $this->actingAs($this->owner)->put('/settings/shop', [...$data, 'slug' => 'Bad Slug!'])->assertSessionHasErrors('slug');
        $this->actingAs($this->owner)->put('/settings/shop', $data)->assertRedirect();

        $this->get('/s/beit-elfasatin')->assertOk()->assertSee('التوصيل في 3 أيام');
        $this->get('/s/beit')->assertNotFound();
    }
}
