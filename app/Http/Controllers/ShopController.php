<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use App\Services\StockService;
use App\Services\WhatsAppAlert;
use App\Support\Nezamy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * لينك الطلب: صفحة عامة لكل براند، العميلة بتختار منها وتطلب بنفسها،
 * والطلب بيوصل اللوحة "جديد" من غير ما يلمس المخزن لحد ما يتأكد.
 */
class ShopController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function show(Brand $brand): View
    {
        if (! $brand->shop_open) {
            return view('shop.closed', compact('brand'));
        }

        return view('shop.show', ['brand' => $brand, 'catalog' => $this->catalog($brand)]);
    }

    public function store(Request $request, Brand $brand): RedirectResponse
    {
        abort_unless($brand->shop_open, 404);

        $v = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^01\d{9}$/'],
            'gov' => ['required', Rule::in(Nezamy::GOVS)],
            'address' => ['required', 'string', 'max:255'],
            'payment' => ['nullable', Rule::in(Nezamy::PAYMENTS)],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.variant_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:20'],
            'website' => ['prohibited'], // فخ للبوتات
        ], [
            'phone.regex' => 'اكتبي رقم موبايل مصري صحيح (11 رقم يبدأ بـ 01).',
            'items.required' => 'اختاري قطعة واحدة على الأقل.',
            'website.prohibited' => 'حصلت مشكلة، جرّبي تاني.',
        ]);

        $order = DB::transaction(function () use ($v, $brand) {
            // نجمع الكميات لكل مقاس ونتأكد إنه متاح فعلاً، والسعر من عندنا مش من الصفحة
            $want = collect($v['items'])->groupBy('variant_id')->map(fn ($g) => $g->sum('qty'));
            $products = Product::withoutGlobalScopes()->where('brand_id', $brand->id)
                ->whereHas('variants', fn ($q) => $q->whereIn('id', $want->keys()))
                ->with(['variants' => fn ($q) => $q->whereIn('id', $want->keys())->lockForUpdate()])->get();

            // القطع المحجوزة لطلبات لينك تانية لسه متأكدتش مش متاحة
            $reserved = app(StockService::class)->reserved($brand->id, $want->keys()->map(fn ($k) => (int) $k)->all());
            $items = [];
            foreach ($want as $vid => $qty) {
                $product = $products->first(fn ($p) => $p->variants->contains('id', (int) $vid));
                $variant = $product?->variants->firstWhere('id', (int) $vid);
                if (! $variant || $variant->archived) {
                    throw ValidationException::withMessages(['items' => 'فيه قطعة في طلبك مبقتش موجودة، شيليها وجرّبي تاني.']);
                }
                $avail = $variant->stock - ($reserved[$variant->id] ?? 0);
                if ($avail < $qty) {
                    $left = max(0, $avail);
                    throw ValidationException::withMessages(['items' => "{$product->name} ({$variant->label()}): ".($left ? "فاضل {$left} بس" : 'خلص للأسف').'.']);
                }
                $items[] = ['variant_id' => $variant->id, 'qty' => (int) $qty, 'price' => $product->price];
            }

            $customer = Customer::withoutGlobalScopes()->where('brand_id', $brand->id)->where('phone', $v['phone'])->first()
                ?? (new Customer)->forceFill(['brand_id' => $brand->id, 'phone' => $v['phone'], 'source' => 'الموقع']);
            $customer->name = $v['name'];
            $customer->gov = $v['gov'];
            $customer->address = $v['address'];
            $customer->save();

            return $this->orders->save(null, [
                'customer_id' => $customer->id,
                'status' => 'new',
                'channel' => 'link',
                'payment' => $v['payment'] ?? 'كاش عند الاستلام',
                'shipping' => $brand->shippingFor($v['gov']),
                'discount' => 0,
                'notes' => $v['notes'] ?? null,
            ], $items, null, $brand->id);
        });

        // الإشعار بيتبعت بعد ما العميلة تشوف صفحة "الطلب وصل"، فمش بيأخّرها
        if (app(WhatsAppAlert::class)->ready($brand)) {
            app()->terminating(fn () => app(WhatsAppAlert::class)->newOrder($order));
        }

        return redirect(URL::signedRoute('shop.done', [$brand, $order->number]));
    }

    public function done(Brand $brand, int $number): View
    {
        $order = Order::withoutGlobalScopes()->where('brand_id', $brand->id)->where('number', $number)
            ->with(['items.product', 'items.variant', 'customer' => fn ($q) => $q->withoutGlobalScopes()])->firstOrFail();

        return view('shop.done', compact('brand', 'order'));
    }

    /** المنتجات بمقاساتها المتاحة، بالشكل اللي الصفحة محتاجاه */
    private function catalog(Brand $brand): array
    {
        $reserved = app(StockService::class)->reserved($brand->id);

        return Product::withoutGlobalScopes()->where('brand_id', $brand->id)
            ->with(['variants', 'sizeSet' => fn ($q) => $q->withoutGlobalScopes()])->orderBy('name')->get()
            ->map(function (Product $p) use ($reserved) {
                $vars = $p->activeVariants();
                $chart = $p->sizeSet && count($p->sizeSet->measures ?? []) ? [
                    'measures' => $p->sizeSet->measures,
                    'rows' => collect($p->sizes)->map(fn ($z) => [$z, collect($p->sizeSet->measures)->map(fn ($m) => $p->sizeSet->value($z, $m))->all()])->all(),
                ] : null;

                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'price' => (float) $p->price,
                    'grad' => Nezamy::gradFor($p->name),
                    'initial' => Nezamy::initial($p->name),
                    'image' => $p->imageUrl(),
                    'sizes' => $p->sizes ?? [],
                    'colors' => collect($p->colors ?? [])->map(fn ($c) => ['name' => $c, 'hex' => Nezamy::colorHex($c)])->all(),
                    'variants' => $vars->map(fn ($v) => ['id' => $v->id, 'size' => $v->size, 'color' => $v->color, 'left' => max(0, min($v->stock - ($reserved[$v->id] ?? 0), 20))])->values()->all(),
                    'chart' => $chart,
                ];
            })
            ->sortBy(fn ($p) => collect($p['variants'])->sum('left') > 0 ? 0 : 1)->values()->all();
    }
}
