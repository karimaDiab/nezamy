<?php

namespace App\Http\Middleware;

use App\Models\Brand;
use App\Services\HoldExpiry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** بيلغي الحجوزات اللي عدّت مدتها قبل ما الصفحة تتحسب، للبراند اللي داخلة أو صاحب اللينك */
class ExpireHolds
{
    public function __construct(private HoldExpiry $holds) {}

    public function handle(Request $request, Closure $next): Response
    {
        $brand = $request->route('brand');
        $id = $brand instanceof Brand ? $brand->id : $request->user()?->brand_id;
        if ($id) {
            // شغل خلفي: لو وقع (مثلاً قبل ما الـ migration يتعمل) الصفحة تفتح عادي ويتسجل الغلط
            try {
                $this->holds->maybe($id);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $next($request);
    }
}
