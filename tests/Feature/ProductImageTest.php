<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductImageTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('uploads');
        $this->actingAs($this->user = User::factory()->create());
    }

    private function base(array $extra = []): array
    {
        return ['name' => 'فستان', 'price' => 400, 'cost' => 200, 'colors' => 'أسود', 'stock' => ['|أسود' => 3]] + $extra;
    }

    public function test_upload_replace_and_remove_image(): void
    {
        $this->post(route('products.store'), $this->base(['image' => UploadedFile::fake()->image('a.jpg', 800, 1000)]))->assertRedirect(route('products.index'));
        $p = Product::first();
        $this->assertStringStartsWith('uploads/products/'.$this->user->brand_id.'/', $p->image);
        $first = substr($p->image, 8);
        Storage::disk('uploads')->assertExists($first);

        $this->get(route('products.index'))->assertSee($p->image, false);
        $this->get(route('shop.show', $this->user->brand))->assertSee(str_replace('/', '\/', $p->image), false);

        // صورة جديدة بتمسح القديمة
        $this->put(route('products.update', $p), $this->base(['image' => UploadedFile::fake()->image('b.png', 600, 600)]));
        $p->refresh();
        Storage::disk('uploads')->assertMissing($first);
        Storage::disk('uploads')->assertExists(substr($p->image, 8));

        // تعديل من غير صورة بيسيبها زي ما هي
        $this->put(route('products.update', $p), $this->base(['price' => 450]));
        $this->assertNotNull($p->fresh()->image);

        $this->put(route('products.update', $p), $this->base(['remove_image' => 1]));
        $this->assertNull($p->fresh()->image);
        $this->assertCount(0, Storage::disk('uploads')->allFiles());
    }

    public function test_rejects_non_images_and_big_files(): void
    {
        $this->post(route('products.store'), $this->base(['image' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]))->assertSessionHasErrors('image');
        $this->post(route('products.store'), $this->base(['image' => UploadedFile::fake()->image('big.jpg')->size(6000)]))->assertSessionHasErrors('image');
        $this->assertSame(0, Product::count());
    }
}
