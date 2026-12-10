<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SizeSet;
use App\Services\ProductService;
use App\Support\Nezamy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private ProductService $products) {}

    public function index(): View
    {
        $products = Product::with('variants')->latest()->get();
        $sold = OrderItem::query()
            ->whereHas('order', fn ($o) => $o->whereNotIn('status', ['cancelled', 'returned']))
            ->selectRaw('product_id, SUM(qty) q')->groupBy('product_id')->pluck('q', 'product_id');
        $priced = $products->where('price', '>', 0);
        $avgMargin = $priced->count() ? (int) round($priced->avg(fn ($p) => ($p->price - $p->cost) / $p->price * 100)) : 0;
        $best = $sold->sortDesc()->keys()->first();

        return view('products.index', [
            'products' => $products, 'sold' => $sold, 'avgMargin' => $avgMargin,
            'best' => $best ? $products->firstWhere('id', $best)?->name : null,
            'soldTotal' => (int) $sold->sum(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Product(['sizes' => [], 'colors' => [], 'low_at' => 3]));
    }

    public function edit(Product $product): View
    {
        return $this->form($product->load('variants'));
    }

    private function form(Product $product): View
    {
        $sets = SizeSet::orderBy('name')->get(['id', 'name', 'sizes']);
        $stock = $product->exists
            ? $product->activeVariants()->mapWithKeys(fn ($v) => [$v->size.'|'.$v->color => $v->stock])->all()
            : [];

        return view('products.form', compact('product', 'sets', 'stock'));
    }

    public function store(Request $request): RedirectResponse
    {
        [$data, $stock] = $this->validated($request);
        $data += $this->image($request, null);
        $this->products->save(null, $data, $stock);

        return redirect()->route('products.index')->with('ok', 'اتحفظ ✓');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        [$data, $stock] = $this->validated($request);
        $data += $this->image($request, $product);
        $this->products->save($product, $data, $stock);

        return redirect()->route('products.index')->with('ok', 'اتحفظ ✓');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if (OrderItem::where('product_id', $product->id)->exists()) {
            return back()->with('ok', 'المنتج ده موجود في طلبات — مينفعش يتحذف');
        }
        $this->dropImage($product->image);
        $product->delete();

        return redirect()->route('products.index')->with('ok', 'المنتج اتحذف');
    }

    /** الصورة الجديدة بتتحفظ في public/uploads/products، والقديمة بتتمسح */
    private function image(Request $request, ?Product $product): array
    {
        $old = $product?->image;
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('products/'.$request->user()->brand_id, 'uploads');
            $this->dropImage($old);

            return ['image' => 'uploads/'.$path];
        }
        if ($request->boolean('remove_image')) {
            $this->dropImage($old);

            return ['image' => null];
        }

        return [];
    }

    private function dropImage(?string $image): void
    {
        // صور البيانات التجريبية (img/) جزء من المشروع، منمسحهاش
        if ($image && str_starts_with($image, 'uploads/')) {
            Storage::disk('uploads')->delete(substr($image, 8));
        }
    }

    private function validated(Request $request): array
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['nullable', 'string', 'max:60'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'size_set_id' => ['nullable', Rule::exists('size_sets', 'id')->where('brand_id', $request->user()->brand_id)],
            'sizes' => ['nullable', 'array', 'max:30'],
            'sizes.*' => ['string', 'max:30'],
            'colors' => ['nullable', 'string', 'max:500'],
            'low_at' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'stock' => ['nullable', 'array'],
            'stock.*' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_image' => ['nullable', 'boolean'],
        ], ['name.required' => 'اكتبي اسم المنتج.', 'image.image' => 'الملف لازم يكون صورة.', 'image.mimes' => 'الصورة لازم تكون JPG أو PNG أو WEBP.', 'image.max' => 'الصورة أكبر من 5 ميجا.']);

        $colors = array_slice(Nezamy::splitList($v['colors'] ?? ''), 0, 20);

        return [[
            'name' => $v['name'],
            'code' => $v['code'] ?? null,
            'price' => (float) ($v['price'] ?? 0),
            'cost' => (float) ($v['cost'] ?? 0),
            'size_set_id' => $v['size_set_id'] ?? null,
            'sizes' => array_values(array_unique(array_map('trim', $v['sizes'] ?? []))),
            'colors' => $colors,
            'low_at' => (int) ($v['low_at'] ?? 3),
        ], array_map('intval', array_filter($v['stock'] ?? [], fn ($x) => $x !== null && $x !== ''))];
    }
}
