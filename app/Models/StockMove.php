<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMove extends Model
{
    use BelongsToBrand;

    public const UPDATED_AT = null;

    protected $fillable = ['brand_id', 'product_variant_id', 'order_id', 'production_id', 'user_id', 'qty', 'type', 'note', 'created_at'];

    protected function casts(): array
    {
        return ['qty' => 'integer', 'created_at' => 'datetime'];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class)->withoutGlobalScopes();
    }
}
