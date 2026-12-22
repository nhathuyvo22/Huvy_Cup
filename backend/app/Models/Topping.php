<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Topping extends Model
{
    protected $fillable = [
        'name',
        'description',
        'price',
        'image',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
        ];
    }

    public function productToppings(): HasMany
    {
        return $this->hasMany(ProductTopping::class);
    }

    public function cartItemToppings(): HasMany
    {
        return $this->hasMany(CartItemTopping::class);
    }

    public function orderItemToppings(): HasMany
    {
        return $this->hasMany(OrderItemTopping::class);
    }

    // Những đồ uống sử dụng Topping này
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(
            Product::class,
            'product_toppings'
        )->withTimestamps();
    }

    // Các quy tắc mà Topping này đứng ở phía thứ nhất
    public function conflicts(): HasMany
    {
        return $this->hasMany(
            ToppingConflict::class,
            'topping_id'
        );
    }

    // Các quy tắc mà Topping này đứng ở phía thứ hai
    public function conflictingWith(): HasMany
    {
        return $this->hasMany(
            ToppingConflict::class,
            'conflicting_topping_id'
        );
    }
}
