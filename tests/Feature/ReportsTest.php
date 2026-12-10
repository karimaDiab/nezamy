<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
        $this->post('/products', ['name' => 'فستان', 'price' => 400, 'cost' => 150, 'sizes' => ['M'], 'colors' => 'أسود', 'stock' => ['M|أسود' => 20], 'low_at' => 3]);
    }

    private function delivered(int $qty = 1, float $discount = 0, string $phone = '01012345678'): Order
    {
        $v = Product::first()->variants->first();
        $this->post('/orders', ['customer_id' => 'new', 'new_name' => 'منى', 'new_phone' => $phone, 'payment' => 'كاش عند الاستلام', 'discount' => $discount,
            'items' => [['variant_id' => $v->id, 'qty' => $qty, 'price' => 400]], 'status' => 'prepared', 'shipping' => 50])->assertSessionHasNoErrors();
        $o = Order::latest('id')->first();
        $this->patch("/orders/{$o->id}/status", ['status' => 'shipping', 'courier' => 'بوسطة']);
        $this->patch("/orders/{$o->id}/status", ['status' => 'delivered']);

        return $o;
    }

    public function test_expenses_can_be_added_filtered_and_deleted(): void
    {
        $this->post('/expenses', ['category' => 'إعلانات', 'amount' => 500, 'note' => 'حملة الشتا', 'on' => today()->toDateString()])->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/expenses', ['category' => 'هدايا', 'amount' => 5, 'on' => today()->toDateString()])->assertSessionHasErrors('category');
        $this->post('/expenses', ['category' => 'إيجار', 'amount' => 0, 'on' => today()->toDateString()])->assertSessionHasErrors('amount');
        $this->post('/expenses', ['category' => 'إيجار', 'amount' => 10, 'on' => today()->addDay()->toDateString()])->assertSessionHasErrors('on');

        $this->get('/expenses')->assertOk()->assertSee('حملة الشتا')->assertSee('500 ج.م');
        $this->get('/expenses?cat=إيجار')->assertOk()->assertDontSee('حملة الشتا');
        $this->get('/expenses?m=2020-01')->assertOk()->assertDontSee('حملة الشتا');

        $e = Expense::first();
        $this->delete("/expenses/{$e->id}")->assertRedirect();
        $this->assertSame(0, Expense::count());
    }

    public function test_profit_and_loss_for_the_period(): void
    {
        $a = $this->delivered(2, 50);          // 800 - 50 = 750، تكلفة 300
        $this->delivered(1, 0, '01022222222'); // 400، تكلفة 150
        $this->post('/expenses', ['category' => 'إعلانات', 'amount' => 200, 'on' => today()->toDateString()]);
        $this->post('/shipping/settlements', ['courier' => 'بوسطة', 'orders' => [$a->id], 'received' => 780]); // المفروض 800، خصموا 20

        $svc = app(ReportService::class);
        [$from, $to] = $svc->range('month');
        $r = $svc->summary($from, $to);
        $this->assertEquals([1150.0, 450.0, 700.0, 20.0, 200.0, 480.0], [$r['revenue'], $r['cogs'], $r['gross'], $r['fees'], $r['exp'], $r['net']]);
        $this->assertSame(2, $r['count']);

        $this->get('/reports')->assertOk()->assertSee('صافي الربح')->assertSee('480 ج.م')->assertSee('فستان');
        $this->get('/reports?p=year')->assertOk();
        $this->get('/reports?p=custom&from=2020-01-01&to=2020-01-31')->assertOk()->assertSee('مفيش مبيعات');
        $this->get('/reports?p=custom&from=nonsense')->assertOk();
    }

    public function test_returned_order_is_not_counted_as_sale(): void
    {
        $v = Product::first()->variants->first();
        $this->post('/orders', ['customer_id' => 'new', 'new_name' => 'منى', 'new_phone' => '01033333333',
            'items' => [['variant_id' => $v->id, 'qty' => 1, 'price' => 400]], 'status' => 'prepared', 'shipping' => 50]);
        $o = Order::latest('id')->first();
        $this->patch("/orders/{$o->id}/status", ['status' => 'shipping', 'courier' => 'بوسطة']);
        $this->patch("/orders/{$o->id}/status", ['status' => 'returned'])->assertSessionHasNoErrors();
        $svc = app(ReportService::class);
        [$from, $to] = $svc->range('30');
        $full = $svc->full($from, $to);
        $this->assertEquals(0, $full['revenue']);
        $this->assertSame(1, $full['returnedCount']);
    }

    public function test_export_csv_contains_orders(): void
    {
        $o = $this->delivered();
        $res = $this->get('/reports/export?p=month')->assertOk();
        $csv = $res->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString((string) $o->number, $csv);
        $this->assertStringContainsString('اتسلّم', $csv);
    }

    public function test_expenses_and_reports_are_isolated_between_brands(): void
    {
        $this->post('/expenses', ['category' => 'إعلانات', 'amount' => 999, 'note' => 'سري', 'on' => today()->toDateString()]);
        $this->delivered();
        $e = Expense::first();

        $this->actingAs(User::factory()->create());
        $this->get('/expenses')->assertDontSee('سري');
        $this->delete("/expenses/{$e->id}")->assertNotFound();
        $this->get('/reports')->assertOk()->assertDontSee('فستان');
        $this->assertStringNotContainsString('منى', $this->get('/reports/export')->streamedContent());
    }
}
