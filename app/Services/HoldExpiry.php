<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Order;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * الإلغاء التلقائي لطلبات اللينك اللي فضلت "جديد" أكتر من مدة الحجز
 * (الافتراضي 48 ساعة) علشان القطع المحجوزة ترجع متاحة.
 * بيشتغل من الجدولة كل ربع ساعة، وكمان أول ما حد يفتح اللوحة أو اللينك
 * (مرة كل دقيقة بالكتير لكل براند) علشان يشتغل حتى لو الجدولة مش متظبطة.
 */
class HoldExpiry
{
    public function __construct(private OrderService $orders) {}

    public function maybe(int $brandId): void
    {
        if (Cache::add("nezamy:holds:{$brandId}", 1, 60)) {
            $this->sweep($brandId);
        }
    }

    /** بيرجّع عدد الطلبات اللي اتلغت */
    public function sweep(?int $brandId = null): int
    {
        $n = 0;
        $brands = Brand::query()->where('hold_hours', '>', 0)->when($brandId, fn ($q) => $q->whereKey($brandId))->get(['id', 'hold_hours']);
        foreach ($brands as $brand) {
            $ids = Order::withoutGlobalScopes()->where('brand_id', $brand->id)->where('status', 'new')->where('channel', 'link')
                ->where('created_at', '<=', now()->subHours($brand->hold_hours))->pluck('id');
            foreach ($ids as $id) {
                $n += DB::transaction(function () use ($id, $brand) {
                    $o = Order::withoutGlobalScopes()->lockForUpdate()->find($id);
                    if (! $o || $o->status !== 'new') {
                        return 0;
                    }
                    $this->orders->moveTo($o, 'cancelled', null, "اتلغى تلقائي: متأكدش خلال {$brand->hold_hours} ساعة", true);

                    return 1;
                });
            }
        }

        return $n;
    }
}
