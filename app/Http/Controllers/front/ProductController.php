<?php

namespace App\Http\Controllers\front;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Slider;
use App\Models\SubCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function getFeatured()
    {
        $products = Product::orderBy('created_at', 'DESC',)
            ->with('category:id,category_name')
            ->where('featured', 1)
            ->where('status', 1)
            ->limit(8)
            ->get();
        return response()->json([
            'status' => 200,
            'data' => $products
        ], 200);
    }
    public function getHotDeals()
    {
        $products = Product::with(['category', 'subcategory', 'brand'])
            ->orderBy('created_at', 'DESC',)
            ->where('hot_deals', 1)
            ->where('status', 1)
            ->limit(12)
            ->get();
        return response()->json([
            'status' => 200,
            'data' => $products
        ], 200);
    }
    public function getSpecialDeals()
    {
        $products = Product::with(['category', 'subcategory', 'brand'])
            ->orderBy('created_at', 'DESC',)
            ->where('special_deals', 1)
            ->where('status', 1)
            ->limit(10)
            ->get();
        return response()->json([
            'status' => 200,
            'data' => $products
        ], 200);
    }

    public function get2Products()
    {
        $products = Product::with(['category', 'subcategory', 'brand'])
            ->orderBy('created_at', 'DESC',)
            ->where('special_offer', 1)
            ->where('status', 1)
            ->limit(2)
            ->get();
        return response()->json([
            'status' => 200,
            'data' => $products
        ], 200);
    }

    public function getCategories()
    {
        $categories = Category::latest()->get();
        return response()->json([
            'status' => 200,
            'data' => $categories
        ], 200);
    }

    public function getSubCategories()
    {
        $subcategories = SubCategory::with('category')
            ->latest()
            ->get();

        return response()->json([
            'status' => 200,
            'data' => $subcategories
        ], 200);
    }

    public function getBrands()
    {
        $brands = Brand::latest()->get();
        return response()->json([
            'status' => 200,
            'data' => $brands
        ], 200);
    }
    public function getProducts()
    {
        $products = Product::with(['category', 'subcategory', 'brand', 'multiImages'])
            ->latest()
            ->get();
        return response()->json([
            'status' => 200,
            'data' => $products
        ], 200);
    }



    public function getProductById($id)
    {
        $product = Product::with(['category', 'subcategory', 'brand', 'multiImages'])
            ->find($id);

        if (!$product) {
            return response()->json([
                'status' => 404,
                'message' => 'Product not found'
            ], 404);
        }

        return response()->json([
            'status' => 200,
            'data' => $product
        ], 200);
    }

    public function getSliders(Request $request)
    {
        try {
            $cacheKey = 'sliders_all';

            // Cache for 24 hours
            $sliders = Cache::remember($cacheKey, 86400, function () {
                return Slider::latest()
                    ->get()
                    ->map(function ($slider) {
                        // Add full image URL
                        $slider->image_url = $slider->image ? Storage::disk('public')->url($slider->image) : null;
                        return $slider;
                    });
            });

            return response()->json([
                'status' => 200,
                'data' => $sliders
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to fetch sliders',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
