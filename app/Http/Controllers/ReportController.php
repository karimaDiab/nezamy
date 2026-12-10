<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\ReportService;
use App\Support\Nezamy;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(Request $request): View
    {
        [$a, $b, $p] = $this->reports->range($request->p, $request->from, $request->to);

        return view('reports.index', ['r' => $this->reports->full($a, $b), 'a' => $a, 'b' => $b, 'p' => $p]);
    }

    /** كل طلبات الفترة في ملف يفتح على إكسل */
    public function export(Request $request): StreamedResponse
    {
        [$a, $b] = $this->reports->range($request->p, $request->from, $request->to);
        $orders = Order::with(['items.product', 'items.variant', 'customer'])->whereBetween('created_at', [$a, $b])->orderBy('number')->get();
        $name = 'orders-'.$a->format('Y-m-d').'-'.$b->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['رقم الطلب', 'التاريخ', 'العميل', 'الموبايل', 'المحافظة', 'المنتجات', 'القطع', 'المنتجات بـ', 'الخصم', 'الشحن', 'الإجمالي', 'التكلفة', 'الدفع', 'شركة الشحن', 'البوليصة', 'الحالة', 'جه منين']);
            foreach ($orders as $o) {
                fputcsv($out, [
                    $o->number, $o->created_at->format('Y-m-d H:i'), $o->customer->name, $o->customer->phone, $o->customer->gov,
                    $o->items->map(fn ($i) => ($i->product->name ?? '').' ('.$i->variant->label().') ×'.$i->qty)->join(' + '),
                    $o->pieces(), $o->subtotal(), $o->discount, $o->shipping, $o->total(),
                    $o->items->sum(fn ($i) => $i->cost * $i->qty), $o->payment, $o->courier, $o->tracking,
                    Nezamy::STATUSES[$o->status]['label'], $o->channel === 'link' ? 'لينك الطلب' : $o->customer->source,
                ]);
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
