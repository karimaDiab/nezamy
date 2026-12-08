<?php

namespace App\Models\Concerns;

use App\Models\Brand;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * كل براند يشوف بياناته بس: أي استعلام بيتقفل على براند المستخدم الداخل،
 * وأي سجل جديد بياخد براند المستخدم لوحده.
 */
trait BelongsToBrand
{
    protected static function bootBelongsToBrand(): void
    {
        static::addGlobalScope('brand', function (Builder $q) {
            if (Auth::check()) {
                $q->where($q->getModel()->getTable().'.brand_id', Auth::user()->brand_id);
            }
        });

        static::creating(function ($model) {
            if (empty($model->brand_id) && Auth::check()) {
                $model->brand_id = Auth::user()->brand_id;
            }
        });
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
}
