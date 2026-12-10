<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Product;
use App\Models\User;
use App\Services\ProductService;
use App\Services\WhatsAppAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppAlertTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->owner->brand->update(['name' => 'بيت الفساتين', 'slug' => 'beit']);
        Auth::setUser($this->owner);
        $this->product = app(ProductService::class)->save(null, ['name' => 'فستان كتان', 'price' => 450, 'cost' => 250, 'sizes' => ['M'], 'colors' => ['بيج'], 'low_at' => 3], ['M|بيج' => 5])->load('variants');
        Auth::logout();
    }

    private function enable(): void
    {
        $this->actingAs($this->owner)->put('/settings/whatsapp', ['wa_on' => 1, 'wa_phone' => '01012345678', 'wa_key' => 'ABC123'])->assertSessionHasNoErrors();
        Auth::logout();
    }

    private function shopOrder(): void
    {
        $this->post('/s/beit', ['name' => 'منى أحمد', 'phone' => '01099998888', 'gov' => 'الجيزة', 'address' => 'الدقي',
            'items' => [['variant_id' => $this->product->variants->first()->id, 'qty' => 2]]])->assertRedirect();
    }

    public function test_link_order_sends_whatsapp_to_owner(): void
    {
        Http::fake(['api.callmebot.com/*' => Http::response('Message queued. You will receive it in a few seconds.')]);
        $this->enable();
        $this->shopOrder();

        Http::assertSentCount(1);
        Http::assertSent(function (HttpRequest $r) {
            return str_starts_with($r->url(), WhatsAppAlert::ENDPOINT)
                && $r['phone'] === '+201012345678' && $r['apikey'] === 'ABC123'
                && str_contains($r['text'], 'طلب جديد #1001') && str_contains($r['text'], 'منى أحمد')
                && str_contains($r['text'], 'فستان كتان') && str_contains($r['text'], '×2');
        });
        $b = Brand::first();
        $this->assertNotNull($b->wa_last_at);
        $this->assertNull($b->wa_last_error);
    }

    public function test_no_message_when_disabled_or_for_panel_orders(): void
    {
        Http::fake();
        $this->shopOrder();
        $this->enable();
        $this->actingAs($this->owner)->post('/orders', ['customer_id' => 'new', 'new_name' => 'هبة', 'new_phone' => '01011112222',
            'items' => [['variant_id' => $this->product->variants->first()->id, 'qty' => 1, 'price' => 450]], 'status' => 'new', 'shipping' => 50]);
        Http::assertNothingSent();
    }

    public function test_failure_does_not_break_the_order_and_is_shown(): void
    {
        Http::fake(['api.callmebot.com/*' => Http::sequence()->push('APIKey is invalid')->pushFailedConnection()->pushFailedConnection()]);
        $this->enable();
        $this->shopOrder();
        $this->assertSame(1, DB::table('orders')->count());
        $this->assertStringContainsString('رفضت', Brand::first()->wa_last_error);

        $this->shopOrder();
        $this->assertSame(2, DB::table('orders')->count());
        $this->actingAs($this->owner->fresh())->get('/settings')->assertSee('مقدرناش نوصل');
    }

    public function test_key_is_encrypted_kept_and_owner_only(): void
    {
        $this->enable();
        $raw = DB::table('brands')->value('wa_key');
        $this->assertNotSame('ABC123', $raw);
        $this->assertSame('ABC123', Brand::first()->wa_key);

        // حفظ من غير كود جديد بيسيب القديم
        $this->actingAs($this->owner)->put('/settings/whatsapp', ['wa_on' => 1, 'wa_phone' => '01012345678', 'wa_key' => '']);
        $this->assertSame('ABC123', Brand::first()->wa_key);
        $this->get('/settings')->assertDontSee('ABC123');

        $this->put('/settings/whatsapp', ['wa_on' => 1, 'wa_phone' => '123'])->assertSessionHasErrors('wa_phone');

        $staff = User::factory()->staff()->create(['brand_id' => $this->owner->brand_id]);
        $this->actingAs($staff)->put('/settings/whatsapp', ['wa_on' => 0])->assertForbidden();
        $this->actingAs($staff)->post('/settings/whatsapp/test')->assertForbidden();
    }

    public function test_test_message_button(): void
    {
        Http::fake(['api.callmebot.com/*' => Http::response('Message queued.')]);
        $this->enable();
        $this->actingAs($this->owner)->post('/settings/whatsapp/test')->assertRedirect()->assertSessionHas('ok', fn ($m) => str_contains($m, 'اتبعتت'));
        Http::assertSent(fn (HttpRequest $r) => str_contains($r['text'], 'رسالة تجربة'));
    }

    public function test_phone_normalization(): void
    {
        $this->assertSame('+201012345678', WhatsAppAlert::intl('01012345678'));
        $this->assertSame('+201012345678', WhatsAppAlert::intl('+20 101 234 5678'));
    }
}
