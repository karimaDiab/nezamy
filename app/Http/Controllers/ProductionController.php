<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Production;
use App\Models\Supplier;
use App\Services\ProductionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductionController extends Controller
{
    public function __construct(private ProductionService $svc) {}

    public function index(Request $request): View
    {
        $status = in_array($request->status, ['open', 'done', 'cancelled'], true) ? $request->status : 'open';
        $all = Production::with(['product', 'supplier', 'items'])->latest('id')->get();
        $open = $all->where('status', 'open');

        return view('production.index', [
            'list' => $all->where('status', $status), 'status' => $status, 'counts' => $all->countBy('status')->all(),
            'pieces' => $open->sum(fn ($p) => $p->planned() - $p->received()),
            'late' => $open->filter->isLate()->count(),
            'value' => $open->sum(fn ($p) => ($p->planned() - $p->received()) * $p->unit_cost),
            'madeMonth' => (int) \App\Models\StockMove::where('type', 'make')->where('created_at', '>=', now()->startOfMonth())->sum('qty'),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $products = Product::with('variants')->orderBy('name')->get();
        if ($products->isEmpty()) {
            return redirect()->route('products.create')->with('ok', 'ضيفي المنتج الأول وبعدين اعملي أمر تصنيع');
        }
        $product = $products->firstWhere('id', (int) $request->product) ?? $products->first();

        return view('production.form', [
            'products' => $products, 'product' => $product,
            'suppliers' => Supplier::orderByRaw("kind = 'مصنع / ورشة' desc")->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'product_id' => ['required', 'integer'],
            'supplier_id' => ['nullable', 'integer', Rule::exists('suppliers', 'id')->where('brand_id', $request->user()->brand_id)],
            'unit_cost' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'due_on' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'qty' => ['nullable', 'array'],
            'qty.*' => ['nullable', 'integer', 'min:0', 'max:99999'],
        ]);
        $product = Product::findOrFail($v['product_id']);
        $p = $this->svc->create($product, [
            'supplier_id' => $v['supplier_id'] ?? null, 'unit_cost' => $v['unit_cost'] ?? 0,
            'due_on' => $v['due_on'] ?? null, 'notes' => $v['notes'] ?? null,
        ], $v['qty'] ?? []);

        return redirect()->route('production.show', $p)->with('ok', "أمر تصنيع #{$p->number} اتعمل ✓");
    }

    public function show(Production $production): View
    {
        $production->load(['product.variants', 'supplier', 'items.variant']);
        $moves = \App\Models\StockMove::where('production_id', $production->id)->with('user')->latest('created_at')->get()
            ->groupBy(fn ($m) => $m->created_at->format('Y-m-d H:i'));

        return view('production.show', ['p' => $production, 'receipts' => $moves]);
    }

    public function receive(Request $request, Production $production): RedirectResponse
    {
        $v = $request->validate([
            'qty' => ['required', 'array'], 'qty.*' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'update_cost' => ['nullable', 'boolean'], 'note' => ['nullable', 'string', 'max:120'],
        ]);
        $n = $this->svc->receive($production, $v['qty'], (bool) ($v['update_cost'] ?? false), $v['note'] ?? null);
        $msg = "اتضاف {$n} قطعة للمخزن ✓";
        if ($production->fresh()->status === 'done') {
            $msg .= ' والأمر اتقفل';
        }

        return redirect()->route('production.show', $production)->with('ok', $msg);
    }

    public function close(Production $production): RedirectResponse
    {
        $this->svc->close($production);

        return redirect()->route('production.show', $production)->with('ok', $production->status === 'done' ? 'الأمر اتقفل على اللي وصل' : 'أمر التصنيع اتلغى');
    }
}
