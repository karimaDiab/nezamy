<?php

namespace App\Http\Controllers;

use App\Models\Production;
use App\Models\Supplier;
use App\Models\SupplierEntry;
use App\Support\Nezamy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->q);
        $all = Supplier::with('entries')->withCount(['productions as open_count' => fn ($w) => $w->where('status', 'open')])->orderBy('name')->get();
        $list = $all->filter(fn ($s) => $q === '' || str_contains($s->name, $q) || str_contains((string) $s->phone, $q) || str_contains($s->kind, $q))
            ->sortByDesc(fn ($s) => $s->balance());

        $month = SupplierEntry::whereDate('on', '>=', now()->startOfMonth()->toDateString());

        return view('suppliers.index', [
            'list' => $list, 'q' => $q, 'count' => $all->count(),
            'owed' => $all->sum(fn ($s) => max(0, $s->balance())),
            'bought' => (clone $month)->whereIn('type', ['purchase', 'production'])->sum('amount'),
            'paid' => (clone $month)->where('type', 'payment')->sum('amount'),
        ]);
    }

    public function create(): View
    {
        return view('suppliers.form', ['supplier' => new Supplier(['kind' => Nezamy::SUPPLIER_KINDS[0]])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $s = Supplier::create($this->data($request));

        return redirect()->route('suppliers.show', $s)->with('ok', "المورد {$s->name} اتضاف ✓");
    }

    public function show(Supplier $supplier): View
    {
        $entries = $supplier->entries()->with(['user', 'production'])->orderBy('on')->orderBy('id')->get();
        $run = 0;
        $rows = $entries->map(function ($e) use (&$run) {
            $run += $e->signed();

            return ['e' => $e, 'bal' => round($run, 2)];
        })->reverse()->values();

        return view('suppliers.show', [
            'supplier' => $supplier, 'rows' => $rows, 'balance' => round($run, 2),
            'bought' => $entries->whereIn('type', ['purchase', 'production'])->sum('amount'),
            'paid' => $entries->where('type', 'payment')->sum('amount'),
            'productions' => $supplier->productions()->with(['product', 'items'])->latest('id')->limit(8)->get(),
        ]);
    }

    public function edit(Supplier $supplier): View
    {
        return view('suppliers.form', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($this->data($request));

        return redirect()->route('suppliers.show', $supplier)->with('ok', 'بيانات المورد اتحفظت ✓');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->entries()->exists() || $supplier->productions()->exists()) {
            return back()->with('ok', 'المورد ده عليه حساب أو تصنيع، مينفعش يتمسح. امسحي الحركات الأول.');
        }
        $supplier->delete();

        return redirect()->route('suppliers.index')->with('ok', 'المورد اتمسح');
    }

    /** فاتورة شراء (ومعاها دفعة لو اتدفع جزء) أو دفعة لوحدها */
    public function entry(Request $request, Supplier $supplier): RedirectResponse
    {
        $v = $request->validate([
            'type' => ['required', Rule::in(['purchase', 'payment'])],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999'],
            'paid' => ['nullable', 'numeric', 'min:0', 'lte:amount'],
            'note' => ['nullable', 'string', 'max:300'],
            'on' => ['required', 'date', 'before_or_equal:today'],
        ]);
        DB::transaction(function () use ($v, $supplier, $request) {
            $base = ['user_id' => $request->user()->id, 'on' => $v['on']];
            $supplier->entries()->create($base + ['type' => $v['type'], 'amount' => $v['amount'], 'note' => $v['note'] ?? null]);
            if ($v['type'] === 'purchase' && ($v['paid'] ?? 0) > 0) {
                $supplier->entries()->create($base + ['type' => 'payment', 'amount' => $v['paid'], 'note' => 'اتدفع مع الفاتورة'.(($v['note'] ?? '') ? ': '.$v['note'] : '')]);
            }
        });

        return redirect()->route('suppliers.show', $supplier)->with('ok', $v['type'] === 'payment' ? 'الدفعة اتسجلت ✓' : 'الفاتورة اتسجلت ✓');
    }

    public function destroyEntry(Supplier $supplier, SupplierEntry $entry): RedirectResponse
    {
        abort_unless($entry->supplier_id === $supplier->id, 404);
        if ($entry->type === 'production') {
            return back()->with('ok', 'حركة التصنيع بتتسجل من أمر التصنيع نفسه، مينفعش تتمسح من هنا.');
        }
        $entry->delete();

        return back()->with('ok', 'الحركة اتمسحت');
    }

    private function data(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'regex:/^[0-9+\s]{7,20}$/'],
            'kind' => ['required', Rule::in(Nezamy::SUPPLIER_KINDS)],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
