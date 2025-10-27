<?php

namespace App\Models;

use App\Models\Product;

use Illuminate\Database\Eloquent\Model;

class MultiImg extends Model
{
    protected $guarded = [];
    protected $table = 'multi_imgs';


    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
