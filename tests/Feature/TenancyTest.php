<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\SizeSet;
use App\Models\StockMove;
use App\Models\User;
use App\Services\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_brands_cannot_see_each_other(): void
    {
        $this->actingAs(User::factory()->create());
        $c = Customer::create(['name' => 'عميلة أ', 'phone' => '01011111111']);
        $this->get('/customers')->assertSee('عميلة أ');

        $this->actingAs(User::factory()->create());
        $this->get('/customers')->assertDontSee('عميلة أ');
        $this->get("/customers/{$c->id}/edit")->assertNotFound();
        $this->assertSame(0, Customer::count());
    }

    public function test_order_numbers_are_per_brand(): void
    {
        $a = User::factory()->create();
        $this->actingAs($a);
        app(DemoSeeder::class)->run();
        $this->actingAs(User::factory()->create());
        app(DemoSeeder::class)->run();

        $this->assertSame(14, Order::count());
        $this->assertSame(1001, (int) Order::min('number'));
        $this->assertSame(14, Order::withoutGlobalScopes()->where('brand_id', $a->brand_id)->count());
    }

    public function test_demo_data_keeps_ledger_balanced_and_pages_render(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/settings/demo')->assertRedirect('/dashboard');

        foreach (ProductVariant::all() as $v) {
            $this->assertSame($v->stock, (int) StockMove::where('product_variant_id', $v->id)->sum('qty'));
        }
        $this->assertSame(3, SizeSet::count());
        $o = Order::first();
        foreach (['/dashboard', '/orders', '/orders?view=board', '/customers', '/products', '/stock', '/stock?filter=low', '/sizes', '/settings', '/orders/create', "/orders/{$o->id}/edit", '/products/create', '/sizes/create', '/stock/receive', '/stock/count', '/shipping', '/shipping/settle/أرامكس', '/orders/print', '/suppliers', '/suppliers/create', '/suppliers/1', '/suppliers/1/edit', '/production', '/production?status=done', '/production/create', '/production/1', '/production/2', '/expenses', '/expenses?m=2020-01', '/reports', '/reports?p=year', '/reports?p=last', '/reports?p=custom&from=2026-01-01&to=2026-12-31'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_staff_cannot_manage_brand_or_team(): void
    {
        $owner = User::factory()->create();
        $staff = User::factory()->staff()->create(['brand_id' => $owner->brand_id]);
        $stranger = User::factory()->staff()->create();

        $this->actingAs($staff);
        $this->put('/settings/brand', ['name' => 'x', 'color' => '#FF6B4A'])->assertForbidden();
        $this->post('/settings/team', ['name' => 'y', 'email' => 'y@t.com', 'password' => 'secret123'])->assertForbidden();
        $this->get('/settings')->assertOk();

        $this->actingAs($owner);
        $this->delete("/settings/team/{$stranger->id}")->assertNotFound();
        $this->delete("/settings/team/{$owner->id}")->assertForbidden();
        $this->post('/settings/team', ['name' => 'سلمى', 'email' => 's@t.com', 'password' => 'secret123'])->assertRedirect();
        $this->assertSame('staff', User::firstWhere('email', 's@t.com')->role);
        $this->delete("/settings/team/{$staff->id}")->assertRedirect();
        $this->assertNull($staff->fresh());
    }

    public function test_size_set_chart_is_saved_by_name(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/sizes', ['name' => 'فساتين', 'sizes' => 'S، M', 'measures' => 'الصدر', 'chart' => [[88], [94]]])->assertRedirect('/sizes');
        $z = SizeSet::first();
        $this->assertSame(['S', 'M'], $z->sizes);
        $this->assertEquals(94, $z->value('M', 'الصدر'));
    }
}
