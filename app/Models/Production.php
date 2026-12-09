<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Production extends Model
{
    use BelongsToBrand;

    protected $fillable = ['product_id', 'supplier_id', 'unit_cost', 'due_on', 'notes', 'user_id'];

    protected function casts(): array
    {
        return ['unit_cost' => 'float', 'due_on' => 'date', 'closed_at' => 'datetime', 'number' => 'integer'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProductionItem::class);
    }

    public function planned(): int
    {
        return (int) $this->items->sum('qty');
    }

    public function received(): int
    {
        return (int) $this->items->sum('received');
    }

    public function progress(): int
    {
        return $this->planned() ? (int) min(100, round($this->received() / $this->planned() * 100)) : 0;
    }

    public function isLate(): bool
    {
        return $this->status === 'open' && $this->due_on && $this->due_on->lt(today());
    }
}
