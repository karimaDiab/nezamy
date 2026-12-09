<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SizeSet extends Model
{
    use BelongsToBrand;

    protected $fillable = ['name', 'sizes', 'measures', 'chart'];

    protected function casts(): array
    {
        return ['sizes' => 'array', 'measures' => 'array', 'chart' => 'array'];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function value(string $size, string $measure): ?string
    {
        $v = $this->chart[$size][$measure] ?? null;

        return $v === null || $v === '' ? null : (string) $v;
    }
}
