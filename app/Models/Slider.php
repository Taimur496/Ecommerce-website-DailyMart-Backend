<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Slider extends Model
{
    use HasFactory;

    protected $fillable = [
        'image',
        'is_active',
        'product_id', // Add this
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // Scope to get only active sliders
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Add relationship to Product
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
