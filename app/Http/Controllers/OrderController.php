<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\OrderService;
use App\Services\StockService;
use App\Support\Nezamy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders, private StockService $stock) {}

    public function index(Request $request): View
    {
        $view = $request->view === 'board' ? 'board' : 'list';
        $status = array_key_exists((string) $request->status, Nezamy::STATUSES) ? $request->status : 'all';
        $q = trim((string) $request->q);

        $base = Order::query()->with(['customer', 'items.variant', 'items.product'])
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('number', 'like', "%$q%")->orWhere('tracking', 'like', "%$q%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%$q%")->orWhere('phone', 'like', "%$q%"))));

        $counts = Order::selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status')->all();
        $counts['all'] = array_sum($counts);
        $openValue = Order::whereIn('status', Nezamy::OPEN)->with('items')->get()->sum(fn ($o) => $o->total());

        if ($view === 'board') {
            $orders = (clone $base)->latest()->limit(400)->get()->groupBy('status');
        } else {
            $orders = (clone $base)->when($status !== 'all', fn ($w) => $w->where('status', $status))->latest()->paginate(25)->withQueryString();
        }

        return view('orders.index', compact('orders', 'counts', 'openValue', 'view', 'status', 'q'));
    }

    public function create(): View
    {
        return $this->form(new Order(['status' => 'new', 'shipping' => 50, 'discount' => 0, 'payment' => Nezamy::PAYMENTS[0]]));
    }

    public function edit(Order $order): View
    {
        return $this->form($order->load(['items', 'events.user', 'customer']));
    }

    private function form(Order $order): View
    {
        $applied = $this->stock->appliedFor($order);
        // المحجوز لطلبات لينك تانية (غير الطلب ده نفسه) مش متاح
        $reserved = $this->stock->reserved(auth()->user()->brand_id, null, $order->id);
        $products = Product::with('variants')->orderBy('name')->get()->map(fn ($p) => [
            'id' => $p->id, 'name' => $p->name, 'price' => $p->price,
            'variants' => $p->variants->map(fn ($v) => [
                'id' => $v->id, 'label' => $v->label(), 'archived' => $v->archived,
                'avail' => $v->stock + ($applied[$v->id] ?? 0) - ($reserved[$v->id] ?? 0),
            ])->values(),
        ])->values();
        $items = old('items', $order->exists
            ? $order->items->map(fn ($i) => ['product_id' => $i->product_id, 'variant_id' => $i->product_variant_id, 'qty' => $i->qty, 'price' => $i->price])->all()
            : []);
        $customers = Customer::orderBy('name')->get(['id', 'name', 'phone']);

        return view('orders.form', compact('order', 'products', 'items', 'customers'));
    }

    public function store(Request $request): RedirectResponse
    {
        [$data, $items] = $this->validated($request);
        $order = $this->orders->save(null, $data, $items);

        return redirect()->route('orders.index')->with('ok', "طلب #{$order->number} اتسجل ✓");
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        [$data, $items] = $this->validated($request);
        $this->orders->save($order, $data, $items);

        return redirect()->route('orders.index')->with('ok', 'اتحفظ ✓');
    }

    public function status(Request $request, Order $order): RedirectResponse
    {
        $request->validate([
            'status' => ['required', Rule::in($order->nextStatuses())],
            'courier' => [Rule::requiredIf($request->status === 'shipping' && ! $order->courier), 'nullable', Rule::in(Nezamy::COURIERS)],
            'tracking' => ['nullable', 'string', 'max:60'],
        ], ['courier.required' => 'اختاري شركة الشحن الأول.']);
        if ($request->status === 'shipping') {
            $order->courier = $request->courier ?: $order->courier;
            $order->tracking = $request->tracking ?: $order->tracking;
        }
        $this->orders->moveTo($order, $request->status);
        $msg = "طلب #{$order->number} بقى: ".Nezamy::STATUSES[$order->status]['label'];
        if ($order->status === 'shipping' && ! $order->tracking) {
            $msg .= ' — متنسيش رقم البوليصة';
        }
        if ($order->status === 'delivered') {
            $msg .= ' 🎉';
        }

        return back()->with('ok', $msg);
    }

    public function destroy(Order $order): RedirectResponse
    {
        $this->orders->delete($order);

        return redirect()->route('orders.index')->with('ok', 'الطلب اتحذف');
    }

    /** @return array{0: array, 1: array} */
    private function validated(Request $request): array
    {
        $isNew = $request->customer_id === 'new';
        $v = $request->validate([
            'customer_id' => ['required'],
            'new_name' => [Rule::requiredIf($isNew), 'nullable', 'string', 'max:120'],
            'new_phone' => [Rule::requiredIf($isNew), 'nullable', 'string', 'max:20'],
            'new_gov' => ['nullable', Rule::in(Nezamy::GOVS)],
            'new_source' => ['nullable', Rule::in(Nezamy::SOURCES)],
            'new_address' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.variant_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:9999'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
            'shipping' => ['nullable', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'payment' => ['nullable', Rule::in(Nezamy::PAYMENTS)],
            'courier' => ['nullable', Rule::in(Nezamy::COURIERS)],
            'tracking' => ['nullable', 'string', 'max:60'],
            'status' => ['required', Rule::in(array_keys(Nezamy::STATUSES))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], ['items.required' => 'ضيفي منتج واحد على الأقل.', 'new_name.required' => 'اكتبي اسم العميل.', 'new_phone.required' => 'اكتبي موبايل العميل.']);

        // المقاسات لازم تكون من منتجات البراند ده بس
        $ids = collect($v['items'])->pluck('variant_id')->unique();
        $ok = ProductVariant::whereIn('id', $ids)->whereHas('product')->pluck('id');
        if ($ok->count() !== $ids->count()) {
            throw ValidationException::withMessages(['items' => 'فيه منتج في الطلب مش موجود.']);
        }

        if ($isNew) {
            $phone = preg_replace('/\s+/', '', $v['new_phone']);
            $customer = Customer::firstOrCreate(['phone' => $phone], [
                'name' => $v['new_name'], 'gov' => $v['new_gov'] ?? null, 'source' => $v['new_source'] ?? null, 'address' => $v['new_address'] ?? null,
            ]);
        } else {
            $customer = Customer::findOrFail($v['customer_id']);
        }

        $data = [
            'customer_id' => $customer->id,
            'status' => $v['status'],
            'payment' => $v['payment'] ?? null,
            'courier' => $v['courier'] ?? null,
            'tracking' => $v['tracking'] ?? null,
            'shipping' => (float) ($v['shipping'] ?? 0),
            'discount' => (float) ($v['discount'] ?? 0),
            'notes' => $v['notes'] ?? null,
        ];
        $items = collect($v['items'])->map(fn ($i) => ['variant_id' => (int) $i['variant_id'], 'qty' => (int) $i['qty'], 'price' => (float) $i['price']])->values()->all();

        return [$data, $items];
    }
}
