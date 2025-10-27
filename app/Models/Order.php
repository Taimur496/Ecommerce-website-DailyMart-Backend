<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded = [];
    public function shippingAddress()
    {
        return $this->hasOne(ShippingAddress::class);
    }

    // One order has many order items
    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    // Optional: if you want to link user
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function shippingCharge()
    {
        return $this->belongsTo(ShippingCharge::class);
    }

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }
}
