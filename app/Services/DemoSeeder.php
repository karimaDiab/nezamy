<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Product;
use App\Models\Settlement;
use App\Models\SizeSet;
use App\Models\Supplier;
use App\Support\Nezamy;
use Illuminate\Support\Facades\DB;

/** بيانات تجريبية للبراند الحالي، بتعدّي على نفس الخدمات علشان المخزن يفضل مظبوط */
class DemoSeeder
{
    public function __construct(private ProductService $products, private OrderService $orders, private StockService $stock, private ProductionService $production) {}

    public function run(): void
    {
        DB::transaction(function () {
            $ago = fn ($d, $min = 0) => now()->subDays($d)->subMinutes($min);
            $chart = fn ($sizes, $measures, $rows) => collect($sizes)->mapWithKeys(fn ($z, $i) => [$z => array_combine($measures, $rows[$i])])->all();

            $sets = [
                SizeSet::create(['name' => 'فساتين وكارديجان', 'sizes' => $s = ['S', 'M', 'L', 'XL', 'XXL'], 'measures' => $m = ['الصدر', 'الوسط', 'الطول'],
                    'chart' => $chart($s, $m, [[88, 72, 125], [94, 78, 127], [100, 84, 129], [106, 90, 131], [112, 96, 133]])]),
                SizeSet::create(['name' => 'بيجامات', 'sizes' => $s = ['M', 'L', 'XL', 'XXL'], 'measures' => $m = ['الصدر', 'طول البنطلون'],
                    'chart' => $chart($s, $m, [[96, 98], [102, 100], [108, 102], [114, 104]])]),
                SizeSet::create(['name' => 'أحذية', 'sizes' => $s = ['37', '38', '39', '40', '41'], 'measures' => $m = ['طول القدم'],
                    'chart' => $chart($s, $m, [[23.5], [24], [24.5], [25.5], [26]])]),
            ];

            $P = [['فستان صيفي كتان', 'DR-01', 450, 250, 0, ['S', 'M', 'L', 'XL'], ['بيج', 'أسود']], ['طقم بيجامة قطن', 'PJ-02', 350, 180, 1, ['M', 'L', 'XL'], ['وردي', 'لبني']], ['شنطة كروس جلد', 'BG-03', 300, 140, null, [], ['أسود', 'بني']], ['إيشارب شيفون', 'SC-04', 120, 50, null, [], ['أوف وايت', 'موف', 'زيتي']], ['كارديجان تريكو', 'CD-05', 520, 300, 0, ['M', 'L', 'XL'], ['رمادي', 'كحلي']]];
            $C = collect([['منى أحمد', '01012345678', 'القاهرة', 'مدينة نصر، شارع عباس العقاد', 'فيسبوك'], ['سارة محمود', '01123456789', 'الجيزة', 'الدقي، شارع التحرير', 'إنستجرام'], ['نورهان علي', '01234567890', 'الإسكندرية', 'سموحة', 'واتساب'], ['هبة سعيد', '01098765432', 'الدقهلية', 'المنصورة، حي الجامعة', 'فيسبوك'], ['ياسمين خالد', '01187654321', 'الشرقية', 'الزقازيق', 'تيك توك'], ['دينا مصطفى', '01276543210', 'القاهرة', 'المعادي', 'إنستجرام']])
                ->map(fn ($c) => Customer::firstOrCreate(['phone' => $c[1]], ['name' => $c[0], 'gov' => $c[2], 'address' => $c[3], 'source' => $c[4]]));

            // [يوم, حالة, عميل, [[منتج, رقم المقاس, كمية]]]
            $plan = [[0, 'new', 0, [[0, 2, 1]]], [0, 'new', 4, [[3, 1, 2], [2, 0, 1]]], [0, 'confirmed', 1, [[1, 2, 1]]], [1, 'prepared', 2, [[4, 3, 1]]], [1, 'shipping', 3, [[0, 4, 1], [3, 0, 1]]], [2, 'shipping', 5, [[2, 1, 1]]], [3, 'delivered', 0, [[1, 0, 2]]], [4, 'delivered', 1, [[0, 2, 1]]], [5, 'delivered', 2, [[3, 1, 3]]], [5, 'returned', 4, [[4, 1, 1]]], [6, 'delivered', 5, [[0, 3, 1], [2, 0, 1]]], [6, 'cancelled', 3, [[1, 4, 1]]], [7, 'returned', 1, [[0, 6, 1]]], [7, 'delivered', 0, [[0, 2, 1], [4, 3, 1]]]];

            // كام قطعة هتتخصم من كل مقاس، علشان الرصيد اللي يفضل في الآخر يبقى متنوع
            $need = [];
            foreach ($plan as [, $st, , $its]) {
                if (in_array($st, Nezamy::DEDUCT, true)) {
                    foreach ($its as [$pi, $vi, $q]) {
                        $need[$pi][$vi] = ($need[$pi][$vi] ?? 0) + $q;
                    }
                }
            }
            $LEFT = [0, 1, 2, 4, 6, 8, 3, 10, 5, 12, 2, 7];
            $products = [];
            foreach ($P as $pi => [$name, $code, $price, $cost, $si, $sizes, $colors]) {
                $stock = [];
                $vi = 0;
                foreach ($sizes ?: [''] as $z) {
                    foreach ($colors ?: [''] as $c) {
                        $stock[$z.'|'.$c] = $LEFT[($pi * 5 + $vi * 3) % count($LEFT)] + ($need[$pi][$vi] ?? 0);
                        $vi++;
                    }
                }
                $products[$pi] = $this->products->save(null, ['name' => $name, 'code' => $code, 'price' => $price, 'cost' => $cost, 'size_set_id' => $si === null ? null : $sets[$si]->id, 'sizes' => $sizes, 'colors' => $colors, 'low_at' => 3, 'image' => $this->demoImage($code)], $stock, $ago(9))->load('variants');
            }

            $couriers = ['بوسطة', 'مايلرز', 'أرامكس'];
            $rows = collect($plan)->map(fn ($r, $k) => [$k, ...$r])->sortBy(fn ($r) => [-$r[1], -$r[0]]);
            foreach ($rows as [$k, $d, $st, $ci, $its]) {
                $at = $ago($d, $k * 10);
                $shipped = in_array($st, ['shipping', 'delivered', 'returned'], true);
                $cust = $C[$ci];
                $items = collect($its)->map(function ($it) use ($products) {
                    [$pi, $vi, $q] = $it;
                    $vars = $products[$pi]->variants->values();

                    return ['variant_id' => $vars[$vi % $vars->count()]->id, 'qty' => $q, 'price' => $products[$pi]->price];
                })->all();
                $data = ['customer_id' => $cust->id, 'status' => $st === 'returned' ? 'shipping' : $st, 'payment' => $k % 4 === 1 ? 'فودافون كاش' : 'كاش عند الاستلام',
                    'courier' => $shipped ? $couriers[$k % 3] : null, 'tracking' => $shipped ? 'TRK'.(48210 + $k * 137) : null,
                    'channel' => in_array($k, [0, 1, 4], true) ? 'link' : 'panel',
                    'shipping' => in_array($cust->gov, ['القاهرة', 'الجيزة'], true) ? 50 : 70, 'discount' => $k === 6 ? 50 : 0];
                $order = $this->orders->save(null, $data, $items, $at);
                if ($st === 'returned') {
                    $this->orders->moveTo($order, 'returned', $at->copy()->addDays(2));
                }
            }

            // تحصيل: تحويلات قديمة وصلت، وتسوية مايلرز على الطلبات القديمة
            Order::where('payment', '!=', Nezamy::COD)->whereIn('status', ['prepared', 'shipping', 'delivered'])->where('created_at', '<', $ago(3))
                ->get()->each(fn ($o) => $o->forceFill(['paid_at' => $o->created_at->copy()->addHours(3)])->save());
            $due = Order::with('items')->where('courier', 'مايلرز')->where('status', 'delivered')->where('payment', Nezamy::COD)->where('created_at', '<', $ago(5))->get();
            if ($due->isNotEmpty()) {
                $exp = $due->sum(fn ($o) => $o->total());
                $s = Settlement::create(['courier' => 'مايلرز', 'expected' => $exp, 'received' => $exp - 15 * $due->count(), 'note' => 'تحويل بنكي', 'user_id' => auth()->id()]);
                $s->forceFill(['created_at' => $ago(2), 'updated_at' => $ago(2)])->save();
                Order::whereIn('id', $due->pluck('id'))->update(['settlement_id' => $s->id]);
            }

            // الموردين والتصنيع
            $ws = Supplier::create(['name' => 'ورشة أم أحمد', 'phone' => '01112223334', 'kind' => 'مصنع / ورشة', 'notes' => 'بتسلّم كل أسبوعين']);
            $fab = Supplier::create(['name' => 'قماش الأزهر', 'phone' => '01223334445', 'kind' => 'قماش']);
            $pack = Supplier::create(['name' => 'مطبعة النور', 'kind' => 'تغليف']);
            $entry = fn ($sup, $type, $amount, $note, $d) => $sup->entries()->create(['type' => $type, 'amount' => $amount, 'note' => $note, 'on' => $ago($d)->toDateString(), 'user_id' => auth()->id()]);
            $entry($fab, 'purchase', 4800, '60 متر كتان بيج وأسود', 20);
            $entry($fab, 'payment', 3000, 'كاش', 20);
            $entry($fab, 'purchase', 2600, '35 متر شيفون', 6);
            $entry($pack, 'purchase', 950, '500 كيس بلوجو البراند', 12);
            $entry($pack, 'payment', 950, 'فودافون كاش', 12);

            $pick = fn ($p, $n) => $p->variants->where('archived', false)->take($n)->mapWithKeys(fn ($v) => [$v->id => 6])->all();
            $done = $this->production->create($products[0], ['supplier_id' => $ws->id, 'unit_cost' => $products[0]->cost, 'due_on' => $ago(8)->toDateString(), 'notes' => 'نفس باترون الموسم اللي فات'], $pick($products[0], 4), $ago(18));
            $this->production->receive($done, $done->items->mapWithKeys(fn ($i) => [$i->product_variant_id => $i->qty])->all(), false, null, $ago(9));
            $entry($ws, 'payment', 2000, 'دفعة من حساب التصنيع', 7);
            $part = $this->production->create($products[1], ['supplier_id' => $ws->id, 'unit_cost' => $products[1]->cost, 'due_on' => $ago(1)->toDateString()], $pick($products[1], 3), $ago(10));
            $this->production->receive($part, [$part->items->first()->product_variant_id => 6], false, 'الدفعة الأولى', $ago(3));
            $this->production->create($products[2], ['supplier_id' => $ws->id, 'unit_cost' => $products[2]->cost, 'due_on' => now()->addDays(10)->toDateString()], $pick($products[2], 3), $ago(2));

            // مصروفات الشهر ده واللي فات
            foreach ([[2, 'إعلانات', 450, 'إعلان فيسبوك وإنستجرام'], [5, 'تغليف', 150, 'شنط ورق وكروت شكر'], [1, 'نت وتليفون', 100, 'باقة الموبايل'],
                [12, 'إعلانات', 250, 'إعلان تيك توك'], [33, 'إيجار', 1500, 'إيجار المخزن'], [35, 'تصوير ومحتوى', 600, 'سيشن تصوير الكوليكشن'], [40, 'مرتبات', 1200, 'مساعدة التجهيز']] as [$d, $c, $amt, $note]) {
                Expense::create(['category' => $c, 'amount' => $amt, 'note' => $note, 'on' => $ago($d)->toDateString(), 'user_id' => auth()->id()]);
            }

            $dress = $products[0]->variants->first(fn ($v) => $v->size === 'M' && $v->color === 'بيج');
            $this->stock->move($dress, 6, 'in', 'من المصنع — فاتورة 52', null, $ago(1));
            $this->stock->move($products[4]->variants->first(), -1, 'adjust', 'جرد — قطعة فيها عيب', null, $ago(2));
        });
    }

    /** صور المنتجات التجريبية من public/img/products/{الكود}.jpg لو موجودة */
    private function demoImage(string $code): ?string
    {
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            if (is_file(public_path("img/products/{$code}.{$ext}"))) {
                return "img/products/{$code}.{$ext}";
            }
        }

        return null;
    }
}
