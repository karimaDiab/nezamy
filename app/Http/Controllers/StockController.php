<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMove;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockController extends Controller
{
    public function __construct(private StockService $stock) {}

    public function index(Request $request): View
    {
        $filter = in_array($request->filter, ['low', 'out'], true) ? $request->filter : 'all';
        $q = trim((string) $request->q);
        $products = Product::with('variants')->orderBy('name')->get();

        $vars = $products->flatMap(fn ($p) => $p->activeVariants()->map(fn ($v) => ['p' => $p, 'v' => $v]));
        $total = $vars->sum(fn ($x) => max(0, $x['v']->stock));
        $value = $vars->sum(fn ($x) => max(0, $x['v']->stock) * $x['p']->cost);
        $low = $vars->filter(fn ($x) => $x['p']->levelOf($x['v']) === 'low');
        $out = $vars->filter(fn ($x) => $x['p']->levelOf($x['v']) === 'out');
        $need = $out->concat($low)->sortBy(fn ($x) => $x['v']->stock)->values();

        $has = fn ($p, $l) => $p->activeVariants()->contains(fn ($v) => $p->levelOf($v) === $l);
        $counts = ['all' => $products->count(), 'low' => $products->filter(fn ($p) => $has($p, 'low'))->count(), 'out' => $products->filter(fn ($p) => $has($p, 'out'))->count()];

        $list = $products->filter(fn ($p) => ($q === '' || str_contains($p->name, $q) || str_contains(mb_strtolower((string) $p->code), mb_strtolower($q)))
            && ($filter === 'all' || $has($p, $filter)));

        $reserved = $this->stock->reserved($request->user()->brand_id);
        $moves = StockMove::with(['variant.product' => fn ($r) => $r->withoutGlobalScopes()])->latest('created_at')->latest('id')->limit(10)->get();

        return view('stock.index', compact('products', 'list', 'total', 'value', 'low', 'out', 'need', 'counts', 'filter', 'q', 'moves', 'reserved'));
    }

    public function form(Request $request, string $mode): View|RedirectResponse
    {
        $products = Product::with('variants')->orderBy('name')->get();
        if ($products->isEmpty()) {
            return redirect()->route('products.create')->with('ok', 'ضيفي منتجات الأول');
        }
        $product = $products->firstWhere('id', (int) $request->product) ?? $products->first();

        $suppliers = \App\Models\Supplier::orderBy('name')->get();

        return view('stock.form', compact('products', 'product', 'mode', 'suppliers'));
    }

    public function store(Request $request, string $mode): RedirectResponse
    {
        $v = $request->validate([
            'product_id' => ['required', 'integer'],
            'qty' => ['nullable', 'array'],
            'qty.*' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'note' => ['nullable', 'string', 'max:190'],
            'supplier_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('suppliers', 'id')->where('brand_id', $request->user()->brand_id)],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:9999999', 'required_with:supplier_id'],
        ], ['amount.required_with' => 'اكتبي قيمة الفاتورة علشان تتسجل على المورد.']);
        $product = Product::with('variants')->findOrFail($v['product_id']);
        $note = $v['note'] ?? null;
        $n = 0;
        foreach ($v['qty'] ?? [] as $vid => $q) {
            if ($q === null || $q === '') {
                continue;
            }
            $variant = $product->variants->firstWhere('id', (int) $vid);
            if (! $variant instanceof ProductVariant || $variant->archived) {
                continue;
            }
            $q = (int) $q;
            if ($mode === 'in') {
                if ($q > 0) {
                    $this->stock->move($variant, $q, 'in', $note);
                    $n += $q;
                }
            } elseif ($q !== $variant->stock) {
                $this->stock->move($variant, $q - $variant->stock, 'adjust', $note ?: 'جرد');
                $n++;
            }
        }

        if ($mode === 'in' && ! $n) {
            return back()->withInput()->withErrors(['qty' => 'اكتبي كمية لمقاس واحد على الأقل.']);
        }
        if ($mode === 'in' && ! empty($v['supplier_id']) && ($v['amount'] ?? 0) > 0) {
            \App\Models\SupplierEntry::create([
                'supplier_id' => $v['supplier_id'], 'type' => 'purchase', 'amount' => $v['amount'], 'user_id' => $request->user()->id,
                'note' => "توريد {$n} قطعة — {$product->name}".($note ? " ({$note})" : ''), 'on' => today()->toDateString(),
            ]);
        }
        $msg = $mode === 'in' ? "اتضاف {$n} قطعة للمخزن ✓" : ($n ? 'الجرد اتسجل ✓ ('.\App\Support\Nezamy::count($n, 'تعديل', 'تعديلات').')' : 'الجرد مطابق للمخزن ✓');

        return redirect()->route('stock.index')->with('ok', $msg);
    }
}
