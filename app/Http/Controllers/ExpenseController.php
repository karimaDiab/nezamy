<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Support\Nezamy;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $m = preg_match('/^\d{4}-\d{2}$/', (string) $request->m) ? CarbonImmutable::createFromFormat('Y-m-d', $request->m.'-01')->startOfMonth() : CarbonImmutable::now()->startOfMonth();
        $cat = array_key_exists((string) $request->cat, Nezamy::EXPENSES) ? $request->cat : null;
        $month = Expense::with('user')->whereDate('on', '>=', $m->toDateString())->whereDate('on', '<=', $m->endOfMonth()->toDateString())->orderByDesc('on')->orderByDesc('id')->get();
        $prevTotal = (float) Expense::whereDate('on', '>=', $m->subMonthNoOverflow()->toDateString())->whereDate('on', '<=', $m->subMonthNoOverflow()->endOfMonth()->toDateString())->sum('amount');
        $byCat = $month->groupBy('category')->map->sum('amount')->sortDesc();

        return view('expenses.index', [
            'm' => $m, 'cat' => $cat, 'list' => $cat ? $month->where('category', $cat) : $month,
            'total' => $month->sum('amount'), 'prevTotal' => $prevTotal, 'byCat' => $byCat,
            'days' => $m->isCurrentMonth() ? now()->day : $m->daysInMonth,
            'isNow' => $m->isCurrentMonth(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'category' => ['required', Rule::in(array_keys(Nezamy::EXPENSES))],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999'],
            'note' => ['nullable', 'string', 'max:300'],
            'on' => ['required', 'date', 'before_or_equal:today', 'after:2000-01-01'],
        ]);
        $e = Expense::create($v + ['user_id' => $request->user()->id]);

        return redirect()->route('expenses.index', ['m' => $e->on->format('Y-m')])->with('ok', 'المصروف اتسجل ✓ ('.Nezamy::money($e->amount).' '.$e->category.')');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $expense->delete();

        return back()->with('ok', 'المصروف اتمسح');
    }
}
