<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SizeSet;
use App\Support\Nezamy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SizeSetController extends Controller
{
    public const PRESETS = [
        'S – XXL' => 'S، M، L، XL، XXL',
        'XS – 3XL' => 'XS، S، M، L، XL، XXL، 3XL',
        '36 – 46' => '36، 38، 40، 42، 44، 46',
        'أحذية 37 – 41' => '37، 38، 39، 40، 41',
        'فري سايز' => 'فري سايز',
    ];

    public function index(): View
    {
        $sets = SizeSet::withCount('products')->orderBy('id')->get();

        $rows = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
            ->where('orders.brand_id', auth()->user()->brand_id)
            ->where('product_variants.size', '!=', '')
            ->whereIn('orders.status', [...Nezamy::DEDUCT, 'returned', 'new'])
            ->selectRaw("product_variants.size as size, SUM(CASE WHEN orders.status = 'returned' THEN order_items.qty ELSE 0 END) as ret, SUM(CASE WHEN orders.status != 'returned' THEN order_items.qty ELSE 0 END) as sold")
            ->groupBy('product_variants.size')->get();
        $sold = $rows->where('sold', '>', 0)->sortByDesc('sold')->take(6)->pluck('sold', 'size')->map(fn ($v) => (int) $v)->all();
        $ret = $rows->where('ret', '>', 0)->sortByDesc('ret')->take(6)->pluck('ret', 'size')->map(fn ($v) => (int) $v)->all();

        $charted = $sets->filter(fn ($z) => count($z->measures ?? []))->values();
        $helper = $charted->map(fn ($z) => ['id' => $z->id, 'name' => $z->name, 'sizes' => $z->sizes, 'measures' => $z->measures, 'chart' => (object) ($z->chart ?? [])]);
        $withSizes = Product::get(['sizes'])->filter(fn ($p) => count($p->sizes ?? []))->count();

        return view('sizes.index', compact('sets', 'sold', 'ret', 'charted', 'helper', 'withSizes'));
    }

    public function create(): View
    {
        return view('sizes.form', ['set' => new SizeSet(['sizes' => [], 'measures' => [], 'chart' => []]), 'presets' => self::PRESETS]);
    }

    public function edit(SizeSet $sizeSet): View
    {
        return view('sizes.form', ['set' => $sizeSet, 'presets' => self::PRESETS]);
    }

    public function store(Request $request): RedirectResponse
    {
        SizeSet::create($this->validated($request));

        return redirect()->route('sizes.index')->with('ok', 'مجموعة المقاسات اتضافت ✓');
    }

    public function update(Request $request, SizeSet $sizeSet): RedirectResponse
    {
        $sizeSet->update($this->validated($request));

        return redirect()->route('sizes.index')->with('ok', 'التعديلات اتحفظت ✓');
    }

    public function destroy(SizeSet $sizeSet): RedirectResponse
    {
        if ($sizeSet->products()->exists()) {
            return back()->withErrors(['set' => 'المجموعة دي مستخدمة في منتجات، غيّري مقاسات المنتجات دي الأول.']);
        }
        $sizeSet->delete();

        return redirect()->route('sizes.index')->with('ok', 'المجموعة اتمسحت');
    }

    private function validated(Request $request): array
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'sizes' => ['required', 'string', 'max:500'],
            'measures' => ['nullable', 'string', 'max:500'],
            'chart' => ['nullable', 'array'],
            'chart.*' => ['array'],
            'chart.*.*' => ['nullable', 'numeric', 'min:0', 'max:9999'],
        ]);
        $sizes = array_values(array_unique(Nezamy::splitList($v['sizes'])));
        $measures = array_values(array_unique(Nezamy::splitList($v['measures'] ?? '')));
        if (! $sizes) {
            throw \Illuminate\Validation\ValidationException::withMessages(['sizes' => 'اكتبي مقاس واحد على الأقل.']);
        }
        $chart = [];
        foreach ($sizes as $si => $z) {
            foreach ($measures as $mi => $m) {
                $val = $v['chart'][$si][$mi] ?? null;
                if ($val !== null && $val !== '') {
                    $chart[$z][$m] = $val + 0;
                }
            }
        }

        return ['name' => $v['name'], 'sizes' => $sizes, 'measures' => $measures, 'chart' => $chart];
    }
}
