<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Settlement extends Model
{
    use BelongsToBrand;

    protected $fillable = ['courier', 'expected', 'received', 'note', 'user_id'];

    protected function casts(): array
    {
        return ['expected' => 'float', 'received' => 'float'];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** الفرق: مصاريف شركة الشحن أو أي نقص */
    public function fees(): float
    {
        return round($this->expected - $this->received, 2);
    }
}
