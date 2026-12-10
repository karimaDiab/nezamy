<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Brand extends Model
{
    use HasFactory;

    protected $hidden = ['wa_key'];

    protected $fillable = ['name', 'slug', 'phone', 'gov', 'bio', 'facebook', 'instagram', 'color', 'shop_open', 'ship_near', 'ship_far', 'shop_note', 'hold_hours'];

    protected function casts(): array
    {
        return ['shop_open' => 'boolean', 'ship_near' => 'float', 'ship_far' => 'float', 'wa_on' => 'boolean', 'hold_hours' => 'integer', 'wa_key' => 'encrypted', 'wa_last_at' => 'datetime'];
    }

    /** مصاريف الشحن حسب المحافظة */
    public function shippingFor(?string $gov): float
    {
        return in_array($gov, ['القاهرة', 'الجيزة'], true) ? $this->ship_near : $this->ship_far;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected static function booted(): void
    {
        static::creating(function (self $b) {
            if (empty($b->slug)) {
                $base = Str::slug($b->name) ?: 'brand';
                $slug = $base;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $base.'-'.Str::lower(Str::random(4));
                }
                $b->slug = $slug;
            }
        });
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
