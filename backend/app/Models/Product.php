<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'description',
        'image',
        'status',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function productSizes(): HasMany
    {
        return $this->hasMany(ProductSize::class);
    }

    public function sizes(): BelongsToMany
    {
        return $this->belongsToMany(Size::class, 'product_sizes')
            ->withPivot(['price', 'status'])
            ->withTimestamps();
    }

    public function productToppings(): HasMany
    {
        return $this->hasMany(ProductTopping::class);
    }

    // Danh sách Topping tương thích với đồ uống
    public function toppings(): BelongsToMany
    {
        return $this->belongsToMany(
            Topping::class,
            'product_toppings'
        )->withTimestamps();
    }
}
