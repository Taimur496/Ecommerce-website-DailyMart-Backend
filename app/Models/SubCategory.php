<?php

namespace App\Models;

use App\Models\Category;
use App\Models\Product;

use Illuminate\Database\Eloquent\Model;

class SubCategory extends Model
{
    protected $guarded = [];
    protected $table = 'sub_categories';
    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }
    public function product()
    {
        return $this->hasMany(product::class);
    }
}
