<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    use BelongsToBrand;

    protected $fillable = ['name', 'phone', 'kind', 'notes'];

    public function entries(): HasMany
    {
        return $this->hasMany(SupplierEntry::class);
    }

    public function productions(): HasMany
    {
        return $this->hasMany(Production::class);
    }

    /** اللي علينا للمورد: الفواتير والتصنيع ناقص الدفعات (محتاجة entries محمّلة أو withSum) */
    public function balance(): float
    {
        $e = $this->relationLoaded('entries') ? $this->entries : $this->entries()->get();

        return round($e->sum(fn ($x) => $x->signed()), 2);
    }
}
