<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    protected $fillable = ['size', 'color', 'stock', 'archived'];

    protected function casts(): array
    {
        return ['stock' => 'integer', 'archived' => 'boolean'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function label(): string
    {
        $l = implode(' · ', array_filter([$this->size, $this->color], fn ($x) => $x !== ''));

        return $l !== '' ? $l : 'مقاس واحد';
    }
}
