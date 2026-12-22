<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Size extends Model
{
    protected $fillable = [
        'name',
        'description'
    ];

    // Giữ quan hệ cũ
    public function productSizes(): HasMany
    {
        return $this->hasMany(ProductSize::class);
    }

    // Quan hệ nhiều-nhiều Size - Product
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_sizes')
            ->withPivot(['price', 'status'])
            ->withTimestamps();
    }
}
