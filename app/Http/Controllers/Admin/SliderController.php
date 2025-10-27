<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Slider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class SliderController extends Controller
{

    public function search(Request $request)
    {
        try {
            $searchTerm = $request->query('search', '');

            $products = Product::when($searchTerm, function ($query) use ($searchTerm) {
                return $query->where('product_name', 'like', "%{$searchTerm}%")
                    ->orWhere('product_slug', 'like', "%{$searchTerm}%")
                    ->orWhere('sku', 'like', "%{$searchTerm}%");
            })
                ->with(['category', 'subcategory', 'brand']) // Load relationships if needed
                ->select('id', 'product_name', 'product_slug', 'selling_price', 'discount_price', 'main_img', 'sku', 'status')
                ->where('status', 1) // Only active products
                ->limit(10)
                ->get()
                ->map(function ($product) {
                    $product->image_url = $product->main_img ?: null;
                    return $product;
                });

            return response()->json([
                'status' => 'success',
                'products' => $products
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to search products'
            ], 500);
        }
    }


    public function index(Request $request)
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
                'status' => 'success',
                'sliders' => $sliders
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch sliders',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Get slider by ID
    public function show($id)
    {
        try {
            $slider = Slider::findOrFail($id);

            // Add full image URL
            $slider->image_url = $slider->image ? Storage::disk('public')->url($slider->image) : null;

            return response()->json([
                'status' => 'success',
                'slider' => $slider
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Slider not found'
            ], 404);
        }
    }

    // Create slider (admin only)
    public function store(Request $request)
    {
        try {
            $request->validate([
                'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                'is_active' => 'boolean',
                'product_id' => 'nullable|exists:products,id', // Add validation
            ]);

            // Check if file exists and is valid
            if (!$request->hasFile('image')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Image file is required'
                ], 422);
            }

            if (!$request->file('image')->isValid()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid image file'
                ], 422);
            }

            // Upload image
            $imagePath = $request->file('image')->store('sliders', 'public');

            if (!$imagePath) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Failed to upload image to storage'
                ], 500);
            }

            // Create slider
            $sliderData = [
                'image' => $imagePath,
                'is_active' => $request->input('is_active', true),
                'product_id' => $request->input('product_id'), // Add product_id
            ];

            $slider = Slider::create($sliderData);

            // Load product relationship
            $slider->load('product');

            // Add full image URL to response
            $slider->image_url = Storage::disk('public')->url($slider->image);

            // Clear cache
            Cache::forget('sliders_all');

            return response()->json([
                'status' => 'success',
                'message' => 'Slider created successfully',
                'slider' => $slider
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create slider',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    // Update slider (admin only)
    public function update(Request $request, $id)
    {
        try {
            $slider = Slider::findOrFail($id);

            $request->validate([
                'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                'is_active' => 'boolean',
                'product_id' => 'nullable|exists:products,id', // Add validation
            ]);

            // If new image uploaded, delete old one and upload new
            if ($request->hasFile('image')) {
                // Delete old image
                if ($slider->image && Storage::disk('public')->exists($slider->image)) {
                    Storage::disk('public')->delete($slider->image);
                }

                // Upload new image
                $imagePath = $request->file('image')->store('sliders', 'public');
                $slider->image = $imagePath;
            }

            // Update other fields
            $slider->is_active = $request->input('is_active', $slider->is_active);
            $slider->product_id = $request->input('product_id', $slider->product_id); // Add this
            $slider->save();

            // Load product relationship
            $slider->load('product');

            // Add full image URL to response
            $slider->image_url = $slider->image ? Storage::disk('public')->url($slider->image) : null;

            // Clear cache
            Cache::forget('sliders_all');

            return response()->json([
                'status' => 'success',
                'message' => 'Slider updated successfully',
                'slider' => $slider
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update slider',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Delete slider (admin only)
    public function destroy($id)
    {
        try {
            $slider = Slider::findOrFail($id);

            // Delete image from storage
            if ($slider->image && Storage::disk('public')->exists($slider->image)) {
                Storage::disk('public')->delete($slider->image);
            }

            // Delete slider record
            $slider->delete();

            // Clear cache
            Cache::forget('sliders_all');

            return response()->json([
                'status' => 'success',
                'message' => 'Slider deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete slider'
            ], 500);
        }
    }
}
