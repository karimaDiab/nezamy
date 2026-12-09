<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use App\Support\Nezamy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use BelongsToBrand;

    protected $fillable = ['customer_id', 'status', 'payment', 'courier', 'tracking', 'shipping', 'discount', 'notes', 'channel'];

    protected function casts(): array
    {
        return ['shipping' => 'float', 'discount' => 'float', 'number' => 'integer'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class)->orderBy('id');
    }

    public function subtotal(): float
    {
        return (float) $this->items->sum(fn ($i) => $i->qty * $i->price);
    }

    public function total(): float
    {
        return $this->subtotal() + $this->shipping - $this->discount;
    }

    public function pieces(): int
    {
        return (int) $this->items->sum('qty');
    }

    public function statusInfo(): array
    {
        return Nezamy::STATUSES[$this->status];
    }

    /** الحالات اللي ينفع الطلب يروح لها من مكانه */
    public function nextStatuses(): array
    {
        return Nezamy::NEXT[$this->status] ?? [];
    }
}
