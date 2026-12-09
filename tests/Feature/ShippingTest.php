<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Settlement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShippingTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->user = User::factory()->create());
        $this->post('/products', ['name' => 'فستان', 'price' => 400, 'cost' => 200, 'sizes' => ['M'], 'colors' => 'أسود', 'stock' => ['M|أسود' => 20], 'low_at' => 3]);
    }

    private function order(string $status = 'prepared', string $payment = 'كاش عند الاستلام', string $phone = '01012345678'): Order
    {
        $v = Product::first()->variants->first();
        $this->post('/orders', [
            'customer_id' => 'new', 'new_name' => 'منى', 'new_phone' => $phone, 'payment' => $payment,
            'items' => [['variant_id' => $v->id, 'qty' => 1, 'price' => 400]], 'status' => $status, 'shipping' => 50,
        ])->assertSessionHasNoErrors();

        return Order::latest('id')->first();
    }

    private function ship(Order $o, string $courier = 'بوسطة'): void
    {
        $this->patch("/orders/{$o->id}/status", ['status' => 'shipping', 'courier' => $courier, 'tracking' => 'TRK1'])->assertSessionHasNoErrors();
    }

    public function test_shipping_requires_courier_and_saves_it(): void
    {
        $o = $this->order();
        $this->patch("/orders/{$o->id}/status", ['status' => 'shipping'])->assertSessionHasErrors('courier');
        $this->assertSame('prepared', $o->fresh()->status);

        $this->ship($o);
        $o->refresh();
        $this->assertSame(['shipping', 'بوسطة', 'TRK1'], [$o->status, $o->courier, $o->tracking]);
        $this->assertSame('transit', $o->moneyState());
    }

    public function test_settlement_marks_orders_collected_and_records_fees(): void
    {
        $a = $this->order(phone: '01011111111');
        $b = $this->order(phone: '01022222222');
        foreach ([$a, $b] as $o) {
            $this->ship($o);
            $this->patch("/orders/{$o->id}/status", ['status' => 'delivered']);
        }
        $this->assertSame('courier', $a->fresh()->moneyState());

        $this->get('/shipping')->assertOk()->assertSee('بوسطة')->assertSee('900 ج.م');
        $this->get('/shipping/settle/بوسطة')->assertOk()->assertSee('#'.$a->number);

        $this->post('/shipping/settlements', ['courier' => 'بوسطة', 'orders' => [$a->id, $b->id], 'received' => 870])
            ->assertRedirect('/shipping')->assertSessionHasNoErrors();
        $s = Settlement::first();
        $this->assertEquals([900.0, 870.0, 30.0], [$s->expected, $s->received, $s->fees()]);
        $this->assertSame('collected', $a->fresh()->moneyState());

        // نفس الطلب ميتسوّاش مرتين
        $this->post('/shipping/settlements', ['courier' => 'بوسطة', 'orders' => [$a->id], 'received' => 450])->assertSessionHasErrors('orders');

        // إلغاء التسوية يرجّع الطلبات
        $this->delete("/shipping/settlements/{$s->id}")->assertRedirect('/shipping');
        $this->assertSame('courier', $a->fresh()->moneyState());
        $this->assertSame(0, Settlement::count());
    }

    public function test_cannot_settle_orders_of_another_courier_or_not_delivered(): void
    {
        $a = $this->order(phone: '01011111111');
        $this->ship($a, 'مايلرز');
        $this->post('/shipping/settlements', ['courier' => 'مايلرز', 'orders' => [$a->id], 'received' => 450])->assertSessionHasErrors('orders');
        $this->patch("/orders/{$a->id}/status", ['status' => 'delivered']);
        $this->post('/shipping/settlements', ['courier' => 'بوسطة', 'orders' => [$a->id], 'received' => 450])->assertSessionHasErrors('orders');
        $this->assertSame(0, Settlement::count());
    }

    public function test_prepaid_order_can_be_marked_paid(): void
    {
        $o = $this->order('confirmed', 'فودافون كاش');
        $this->assertSame('awaiting', $o->moneyState());
        $this->get('/shipping')->assertSee('#'.$o->number);
        $this->patch("/orders/{$o->id}/paid")->assertRedirect();
        $this->assertSame('paid', $o->fresh()->moneyState());

        $cod = $this->order('confirmed', 'كاش عند الاستلام', '01099999999');
        $this->patch("/orders/{$cod->id}/paid")->assertStatus(422);
    }

    public function test_print_slips_show_amount_to_collect(): void
    {
        $o = $this->order();
        $this->get('/orders/print')->assertOk()->assertSee('#'.$o->number)->assertSee('المطلوب تحصيله')->assertSee('450 ج.م');
    }

    public function test_settlements_are_isolated_between_brands(): void
    {
        $a = $this->order();
        $this->ship($a);
        $this->patch("/orders/{$a->id}/status", ['status' => 'delivered']);
        $this->post('/shipping/settlements', ['courier' => 'بوسطة', 'orders' => [$a->id], 'received' => 450]);
        $s = Settlement::first();

        $this->actingAs(User::factory()->create());
        $this->delete("/shipping/settlements/{$s->id}")->assertNotFound();
        $this->post('/shipping/settlements', ['courier' => 'بوسطة', 'orders' => [$a->id], 'received' => 1])->assertSessionHasErrors('orders');
        $this->patch("/orders/{$a->id}/paid")->assertNotFound();
    }
}
