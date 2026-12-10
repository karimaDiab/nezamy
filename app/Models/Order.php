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
        return ['paid_at' => 'datetime', 'shipping' => 'float', 'discount' => 'float', 'number' => 'integer'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function settlement(): BelongsTo
    {
        return $this->belongsTo(Settlement::class);
    }

    /** كاش عند الاستلام: الفلوس بتعدّي على شركة الشحن */
    /** إمتى الحجز بتاع طلب اللينك ده هيتلغي لو متأكدش (null لو مفيش إلغاء تلقائي) */
    public function holdEndsAt(int $hours): ?\Illuminate\Support\Carbon
    {
        if ($hours <= 0 || $this->status !== 'new' || $this->channel !== 'link') {
            return null;
        }

        return $this->created_at->copy()->addHours($hours);
    }

    public function isCod(): bool
    {
        return ! $this->payment || $this->payment === Nezamy::COD;
    }

    /**
     * الفلوس فين؟ null لو لسه بدري أو الطلب اتقفل من غير فلوس.
     * transit: في الطريق · courier: اتسلّم والفلوس مع شركة الشحن · collected: وصلتك
     * awaiting: تحويل لسه ما وصلش · paid: التحويل وصل
     */
    public function moneyState(): ?string
    {
        if (in_array($this->status, ['cancelled', 'returned'], true)) {
            return null;
        }
        if (! $this->isCod()) {
            return $this->paid_at ? 'paid' : 'awaiting';
        }

        return match ($this->status) {
            'shipping' => 'transit',
            'delivered' => $this->settlement_id ? 'collected' : 'courier',
            default => null,
        };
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
