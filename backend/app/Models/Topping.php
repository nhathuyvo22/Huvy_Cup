<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Topping extends Model
{
    protected $fillable = ['name', 'description', 'price', 'image', 'status'];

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
}
