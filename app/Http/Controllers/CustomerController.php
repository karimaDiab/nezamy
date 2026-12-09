<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Support\Nezamy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->q);
        $customers = Customer::query()
            ->withCount(['orders', 'orders as returned_count' => fn ($o) => $o->where('status', 'returned')])
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%$q%")->orWhere('phone', 'like', "%$q%")))
            ->latest()->paginate(30)->withQueryString();

        $spent = Order::where('status', 'delivered')->whereIn('customer_id', $customers->pluck('id'))->with('items')->get()
            ->groupBy('customer_id')->map(fn ($os) => $os->sum(fn ($o) => $o->total()));

        $all = Customer::count();
        $repeat = Order::where('status', '!=', 'cancelled')->selectRaw('customer_id')->groupBy('customer_id')->havingRaw('COUNT(*) > 1')->get()->count();
        $topSource = Customer::whereNotNull('source')->selectRaw('source, COUNT(*) c')->groupBy('source')->orderByDesc('c')->value('source');
        $govs = Customer::whereNotNull('gov')->distinct()->count('gov');

        return view('customers.index', compact('customers', 'spent', 'all', 'repeat', 'topSource', 'govs', 'q'));
    }

    public function create(): View
    {
        return view('customers.form', ['customer' => new Customer(['gov' => Nezamy::GOVS[0], 'source' => Nezamy::SOURCES[0]])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Customer::create($this->validated($request));

        return redirect()->route('customers.index')->with('ok', 'اتحفظ ✓');
    }

    public function edit(Customer $customer): View
    {
        return view('customers.form', compact('customer'));
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $customer->update($this->validated($request, $customer));

        return redirect()->route('customers.index')->with('ok', 'اتحفظ ✓');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        if ($customer->orders()->exists()) {
            return back()->with('ok', 'مينفعش تحذفي عميل عنده طلبات');
        }
        $customer->delete();

        return redirect()->route('customers.index')->with('ok', 'العميل اتحذف');
    }

    private function validated(Request $request, ?Customer $c = null): array
    {
        $request->merge(['phone' => preg_replace('/\s+/', '', (string) $request->phone)]);

        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20', Rule::unique('customers')->where('brand_id', $request->user()->brand_id)->ignore($c?->id)],
            'gov' => ['nullable', Rule::in(Nezamy::GOVS)],
            'source' => ['nullable', Rule::in(Nezamy::SOURCES)],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], ['phone.unique' => 'فيه عميل تاني بنفس الرقم.']);
    }
}
