<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierEntry extends Model
{
    use BelongsToBrand;

    protected $fillable = ['supplier_id', 'production_id', 'user_id', 'type', 'amount', 'note', 'on'];

    protected function casts(): array
    {
        return ['amount' => 'float', 'on' => 'date'];
    }

    /** موجب = علينا، سالب = دفعنا */
    public function signed(): float
    {
        return $this->type === 'payment' ? -$this->amount : $this->amount;
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function production(): BelongsTo
    {
        return $this->belongsTo(Production::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
