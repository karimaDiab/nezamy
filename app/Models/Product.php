<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Product extends Model
{
    use BelongsToBrand;

    protected $fillable = ['name', 'code', 'image', 'price', 'cost', 'size_set_id', 'sizes', 'colors', 'low_at'];

    protected function casts(): array
    {
        return ['sizes' => 'array', 'colors' => 'array', 'price' => 'float', 'cost' => 'float', 'low_at' => 'integer'];
    }

    /** صورة المنتج: المرفوعة في uploads/ أو صور البيانات التجريبية في img/ */
    public function imageUrl(): ?string
    {
        return $this->image ? asset($this->image) : null;
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function sizeSet(): BelongsTo
    {
        return $this->belongsTo(SizeSet::class);
    }

    /** @return Collection<int, ProductVariant> */
    public function activeVariants(): Collection
    {
        return $this->variants->where('archived', false)->values();
    }

    public function findVariant(string $size, string $color): ?ProductVariant
    {
        return $this->variants->first(fn ($v) => $v->size === $size && $v->color === $color);
    }

    public function stock(): int
    {
        return (int) $this->activeVariants()->sum(fn ($v) => max(0, $v->stock));
    }

    public function levelOf(ProductVariant $v): string
    {
        return $v->stock <= 0 ? 'out' : ($v->stock <= $this->low_at ? 'low' : 'ok');
    }

    /** ok / part / out للمنتج كله */
    public function level(): string
    {
        $ls = $this->activeVariants()->map(fn ($v) => $this->levelOf($v));
        if ($ls->isNotEmpty() && $ls->every(fn ($l) => $l === 'out')) {
            return 'out';
        }

        return $ls->contains(fn ($l) => $l !== 'ok') ? 'part' : 'ok';
    }

    public function margin(): int
    {
        return $this->price > 0 ? max(0, (int) round(($this->price - $this->cost) / $this->price * 100)) : 0;
    }
}
