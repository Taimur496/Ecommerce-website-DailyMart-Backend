<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShippingCharge extends Model
{
    use HasFactory;

    protected $fillable = [
        'region',
        'charge',
        'min_order_value',
        'free_shipping_threshold',
        'is_active',
    ];

    protected $casts = [
        'charge' => 'decimal:2',
        'min_order_value' => 'decimal:2',
        'free_shipping_threshold' => 'decimal:2',
        'is_active' => 'boolean',
    ];
}
