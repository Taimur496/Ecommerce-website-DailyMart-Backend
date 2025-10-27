<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Coupon extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'type',
        'value',
        'min_order_value',
        'max_discount',
        'usage_limit',
        'usage_per_user',
        'is_active',
        'start_date',
        'expiry_date',
        'product_ids',
        'description',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'min_order_value' => 'decimal:2',
        'max_discount' => 'decimal:2',
        'is_active' => 'boolean',
        'start_date' => 'datetime',
        'expiry_date' => 'datetime',
        'product_ids' => 'array',
    ];

    public function couponUsages()
    {
        return $this->hasMany(CouponUsage::class);
    }

    // Check if coupon is valid
    // public function isValid()
    // {
    //     if (!$this->is_active) {
    //         return false;
    //     }

    //     $now = Carbon::now();

    //     if ($this->start_date && $now->lt($this->start_date)) {
    //         return false;
    //     }

    //     if ($this->expiry_date && $now->gt($this->expiry_date)) {
    //         return false;
    //     }

    //     if ($this->usage_limit && $this->couponUsages()->count() >= $this->usage_limit) {
    //         return false;
    //     }

    //     return true;
    // }


    public function isValid()
    {
        if (!$this->is_active) {
            return false;
        }

        $now = Carbon::now();

        // Check start date (only compare dates, not time)
        if ($this->start_date && $now->startOfDay()->lt($this->start_date->startOfDay())) {
            return false;
        }

        // Check expiry date (compare end of day)
        if ($this->expiry_date && $now->endOfDay()->gt($this->expiry_date->endOfDay())) {
            return false;
        }

        if ($this->usage_limit && $this->couponUsages()->count() >= $this->usage_limit) {
            return false;
        }

        return true;
    }

    // Check if user can use this coupon
    public function canUseByUser($userId)
    {
        $usageCount = $this->couponUsages()
            ->where('user_id', $userId)
            ->count();

        return $usageCount < $this->usage_per_user;
    }

    // Calculate discount
    public function calculateDiscount($subtotal, $productIds = [])
    {
        // Check if coupon applies to specific products
        if ($this->product_ids && count($this->product_ids) > 0) {
            $hasMatchingProduct = !empty(array_intersect($this->product_ids, $productIds));
            if (!$hasMatchingProduct) {
                return 0;
            }
        }

        // Check minimum order value
        if ($subtotal < $this->min_order_value) {
            return 0;
        }

        if ($this->type === 'percentage') {
            $discount = ($subtotal * $this->value) / 100;

            // Apply max discount if set
            if ($this->max_discount && $discount > $this->max_discount) {
                $discount = $this->max_discount;
            }

            return round($discount, 2);
        } elseif ($this->type === 'fixed') {
            return min($this->value, $subtotal);
        }

        return 0;
    }
}
