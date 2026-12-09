<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['product_variant_id', 'qty', 'received'];

    protected function casts(): array
    {
        return ['qty' => 'integer', 'received' => 'integer'];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function left(): int
    {
        return max(0, $this->qty - $this->received);
    }
}
