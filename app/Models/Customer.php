<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use BelongsToBrand;

    protected $fillable = ['name', 'phone', 'gov', 'address', 'source', 'notes'];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
