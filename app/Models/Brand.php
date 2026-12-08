<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Brand extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'phone', 'gov', 'bio', 'facebook', 'instagram', 'color'];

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
