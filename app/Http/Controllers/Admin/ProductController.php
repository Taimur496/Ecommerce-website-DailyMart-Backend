<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductMultiImage;
use App\Models\Category;
use App\Models\SubCategory;
use App\Models\Brand;
use App\Models\MultiImg;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    /**
     * Display a listing of products
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Product::with(['category', 'subcategory', 'brand', 'multiImages'])
                ->orderBy('created_at', 'desc');

            // Search functionality
            if ($request->has('search')) {
                $search = $request->search;
                $query->where('product_name', 'like', "%{$search}%")
                    ->orWhere('product_slug', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('product_code', 'like', "%{$search}%")
                    ->orWhereHas('category', function ($q) use ($search) {
                        $q->where('category_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('subcategory', function ($q) use ($search) {
                        $q->where('subcategory_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('brand', function ($q) use ($search) {
                        $q->where('brand_name', 'like', "%{$search}%");
                    });
            }

            // Filter by category
            if ($request->has('category_id')) {
                $query->where('category_id', $request->category_id);
            }

            // Filter by subcategory
            if ($request->has('subcategory_id')) {
                $query->where('subcategory_id', $request->subcategory_id);
            }

            // Filter by brand
            if ($request->has('brand_id')) {
                $query->where('brand_id', $request->brand_id);
            }

            // Filter by status
            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            // Pagination
            $perPage = $request->get('per_page', 15);
            $products = $query->paginate($perPage);

            // Transform products to ensure proper image URLs
            $transformedProducts = $products->getCollection()->map(function ($product) {
                // Ensure image URL is absolute
                if ($product->main_img && !str_starts_with($product->main_img, 'http')) {
                    $product->main_img = asset('storage/products/' . basename($product->main_img));
                }

                // Ensure multi-images URLs are absolute
                if ($product->multiImages) {
                    $product->multiImages->transform(function ($multiImage) {
                        if ($multiImage->multi_img && !str_starts_with($multiImage->multi_img, 'http')) {
                            $multiImage->multi_img = asset('storage/products/multi/' . basename($multiImage->multi_img));
                        }
                        return $multiImage;
                    });
                }

                return $product;
            });

            return response()->json([
                'status' => 200,
                'message' => 'Products retrieved successfully',
                'data' => $transformedProducts,
                'meta' => [
                    'current_page' => $products->currentPage(),
                    'last_page' => $products->lastPage(),
                    'per_page' => $products->perPage(),
                    'total' => $products->total(),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to retrieve products',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created product
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'category_id' => 'required|exists:categories,id',
                'subcategory_id' => 'required|exists:sub_categories,id',
                'brand_id' => 'required|exists:brands,id',
                'product_name' => 'required|string|max:255|unique:products,product_name',
                'product_slug' => 'nullable|string|max:255|unique:products,product_slug',
                'selling_price' => 'required|numeric|min:0',
                'discount_price' => 'nullable|numeric|min:0',
                'product_qty' => 'nullable|integer|min:0',
                'sku' => 'required|string|max:255|unique:products,sku',
                'product_code' => 'nullable|string|max:255',
                'product_tags' => 'nullable|string|max:255',
                'product_size' => 'nullable|string|max:255',
                'product_color' => 'nullable|string|max:255',
                'long_descp' => 'nullable|string',
                'short_descp' => 'nullable|string',
                'main_img' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                'multi_img' => 'nullable|array',
                'multi_img.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                'hot_deals' => 'nullable|in:0,1',
                'featured' => 'nullable|in:0,1',
                'special_offer' => 'nullable|in:0,1',
                'special_deals' => 'nullable|in:0,1',
                'status' => 'required|in:0,1',

            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $data = $request->all();

            // Auto-generate slug if not provided
            if (empty($data['product_slug'])) {
                $data['product_slug'] = $this->generateUniqueSlug($data['product_name']);
            } else {
                $data['product_slug'] = Str::slug($data['product_slug']);
            }

            // Handle main image upload
            if ($request->hasFile('main_img')) {
                $image = $request->file('main_img');
                $imageName = time() . '_' . Str::random(10) . '.' . $image->getClientOriginalExtension();
                $imagePath = $image->storeAs('products', $imageName, 'public');

                // Store the full URL for API consumption
                $data['main_img'] = asset('storage/' . $imagePath);
            }

            // Set default values for boolean fields
            $data['hot_deals'] = $request->has('hot_deals') ? $request->hot_deals : 0;
            $data['featured'] = $request->has('featured') ? $request->featured : 0;
            $data['special_offer'] = $request->has('special_offer') ? $request->special_offer : 0;
            $data['special_deals'] = $request->has('special_deals') ? $request->special_deals : 0;
            $data['status'] = $request->has('status') ? $request->status : 1;

            $product = Product::create($data);

            // Handle multi-image uploads
            if ($request->hasFile('multi_img')) {
                foreach ($request->file('multi_img') as $multiImage) {
                    $multiImageName = time() . '_' . Str::random(10) . '_multi.' . $multiImage->getClientOriginalExtension();
                    $multiImagePath = $multiImage->storeAs('products/multi', $multiImageName, 'public');

                    MultiImg::create([
                        'product_id' => $product->id,
                        'multi_img' => asset('storage/' . $multiImagePath),
                    ]);
                }
            }

            // Load relationships for response
            $product->load(['category', 'subcategory', 'brand', 'multiImages']);

            return response()->json([
                'status' => 201,
                'message' => 'Product created successfully',
                'data' => $product
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to create product',
                'error' => $e->getMessage()
            ], 500);
        }
    }




    /**
     * Display the specified product
     */
    public function show($id): JsonResponse
    {
        try {
            $product = Product::with(['category', 'subcategory', 'brand', 'multiImages'])->findOrFail($id);

            return response()->json([
                'status' => 200,
                'message' => 'Product retrieved successfully',
                'data' => $product
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 404,
                'message' => 'Product not found',
                'error' => $e->getMessage()
            ], 404);
        }
    }



    /**
     * Update the specified product
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $product = Product::findOrFail($id);

            // Create validation rules dynamically based on what's being updated
            $rules = [];

            if ($request->has('category_id')) {
                $rules['category_id'] = 'required|exists:categories,id';
            }

            if ($request->has('subcategory_id')) {
                $rules['subcategory_id'] = 'required|exists:sub_categories,id';
            }

            if ($request->has('brand_id')) {
                $rules['brand_id'] = 'required|exists:brands,id';
            }

            if ($request->has('product_name')) {
                $rules['product_name'] = 'required|string|max:255|unique:products,product_name,' . $id;
            }

            if ($request->has('product_slug')) {
                $rules['product_slug'] = 'nullable|string|max:255|unique:products,product_slug,' . $id;
            }

            if ($request->has('selling_price')) {
                $rules['selling_price'] = 'required|numeric|min:0';
            }

            if ($request->has('sku')) {
                $rules['sku'] = 'required|string|max:255|unique:products,sku,' . $id;
            }

            // Add other field rules only if they're present
            $optionalFields = [
                'discount_price' => 'nullable|numeric|min:0',
                'product_qty' => 'nullable|integer|min:0',
                'product_code' => 'nullable|string|max:255',
                'product_tags' => 'nullable|string|max:255',
                'product_size' => 'nullable|string|max:255',
                'product_color' => 'nullable|string|max:255',
                'long_descp' => 'nullable|string',
                'short_descp' => 'nullable|string',
                'main_img' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                'multi_img' => 'nullable|array',
                'multi_img.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                'hot_deals' => 'nullable|in:0,1',
                'featured' => 'nullable|in:0,1',
                'special_offer' => 'nullable|in:0,1',
                'special_deals' => 'nullable|in:0,1',
                'status' => 'required|in:0,1',

            ];

            foreach ($optionalFields as $field => $rule) {
                if ($request->has($field)) {
                    $rules[$field] = $rule;
                }
            }

            $validator = Validator::make($request->all(), $rules);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $data = [];

            // Only update fields that are actually sent in the request
            $fillableFields = [
                'category_id',
                'subcategory_id',
                'brand_id',
                'product_name',
                'selling_price',
                'discount_price',
                'product_qty',
                'sku',
                'product_code',
                'product_tags',
                'product_size',
                'product_color',
                'long_descp',
                'short_descp',
                'hot_deals',
                'featured',
                'special_offer',
                'special_deals',
                'status'
            ];

            foreach ($fillableFields as $field) {
                if ($request->has($field)) {
                    $data[$field] = $request->input($field);
                }
            }

            // Handle slug update
            if ($request->has('product_slug')) {
                if (empty($request->input('product_slug'))) {
                    // If slug is empty, generate from name
                    $data['product_slug'] = $this->generateUniqueSlug($request->input('product_name', $product->product_name), $id);
                } else {
                    $data['product_slug'] = Str::slug($request->input('product_slug'));
                }
            } elseif ($request->has('product_name') && $request->input('product_name') !== $product->product_name) {
                // If name changed but no slug provided, update slug from name
                $data['product_slug'] = $this->generateUniqueSlug($request->input('product_name'), $id);
            }

            // Handle main image upload
            if ($request->hasFile('main_img')) {
                // Delete old image if exists
                if ($product->main_img) {
                    $this->deleteImage($product->main_img);
                }

                $image = $request->file('main_img');
                $imageName = time() . '_' . Str::random(10) . '.' . $image->getClientOriginalExtension();
                $imagePath = $image->storeAs('products', $imageName, 'public');

                $data['main_img'] = asset('storage/' . $imagePath);
            }

            // Handle multi-image uploads (IMPROVED LOGIC)
            if ($request->hasFile('multi_img') || $request->has('keep_multi_img')) {
                // Get images to keep from the request
                $keepMultiImages = $request->input('keep_multi_img', []);

                // Get current multi-images from database
                $currentMultiImages = $product->multiImages;

                // Delete images that are not in the keep list
                foreach ($currentMultiImages as $multiImage) {
                    if (!in_array($multiImage->multi_img, $keepMultiImages)) {
                        $this->deleteMultiImage($multiImage->multi_img);
                        $multiImage->delete();
                    }
                }

                // Upload new multi-images
                if ($request->hasFile('multi_img')) {
                    foreach ($request->file('multi_img') as $multiImage) {
                        $multiImageName = time() . '_' . Str::random(10) . '_multi.' . $multiImage->getClientOriginalExtension();
                        $multiImagePath = $multiImage->storeAs('products/multi', $multiImageName, 'public');

                        MultiImg::create([
                            'product_id' => $product->id,
                            'multi_img' => asset('storage/' . $multiImagePath),
                        ]);
                    }
                }
            }

            // Update the product with only the changed data
            if (!empty($data)) {
                $product->update($data);
            }

            // Refresh the model to get updated relationships
            $product->load(['category', 'subcategory', 'brand', 'multiImages']);

            return response()->json([
                'status' => 200,
                'message' => 'Product updated successfully',
                'data' => $product
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to update product',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified product
     */
    public function destroy($id): JsonResponse
    {
        try {
            $product = Product::findOrFail($id);

            // Delete the main image file if it exists
            if ($product->main_img) {
                $this->deleteImage($product->main_img);
            }

            // Delete multi-images if they exist
            foreach ($product->multiImages as $multiImage) {
                $this->deleteMultiImage($multiImage->multi_img);
            }

            $product->delete();

            return response()->json([
                'status' => 200,
                'message' => 'Product deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to delete product',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Helper method to delete main image file
     */
    private function deleteImage($imagePath): void
    {
        try {
            if ($imagePath) {
                // Extract filename from URL path
                $filename = basename(parse_url($imagePath, PHP_URL_PATH));
                $fullPath = 'products/' . $filename;

                // Delete from public disk
                if (Storage::disk('public')->exists($fullPath)) {
                    Storage::disk('public')->delete($fullPath);
                }
            }
        } catch (\Exception $e) {
            // Log error but don't throw - we don't want image deletion to prevent product deletion
            \Log::warning('Failed to delete product image: ' . $e->getMessage());
        }
    }

    /**
     * Helper method to delete multi-image file
     */
    private function deleteMultiImage($imagePath): void
    {
        try {
            if ($imagePath) {
                // Extract filename from URL path
                $filename = basename(parse_url($imagePath, PHP_URL_PATH));
                $fullPath = 'products/multi/' . $filename;

                // Delete from public disk
                if (Storage::disk('public')->exists($fullPath)) {
                    Storage::disk('public')->delete($fullPath);
                }
            }
        } catch (\Exception $e) {
            // Log error but don't throw - we don't want image deletion to prevent product deletion
            \Log::warning('Failed to delete product multi-image: ' . $e->getMessage());
        }
    }

    /**
     * Generate unique slug from product name
     */
    private function generateUniqueSlug($name, $excludeId = null): string
    {
        $baseSlug = Str::slug($name);
        $slug = $baseSlug;
        $counter = 1;

        while (true) {
            $query = Product::where('product_slug', $slug);

            if ($excludeId) {
                $query->where('id', '!=', $excludeId);
            }

            if (!$query->exists()) {
                break;
            }

            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Get products by category
     */
    public function getByCategory($categoryId): JsonResponse
    {
        try {
            $products = Product::with(['category', 'subcategory', 'brand', 'multiImages'])
                ->where('category_id', $categoryId)
                ->where('status', 1)
                ->orderBy('product_name', 'asc')
                ->get();

            return response()->json([
                'status' => 200,
                'message' => 'Products retrieved successfully',
                'data' => $products
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to retrieve products',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get products by subcategory
     */
    public function getBySubcategory($subcategoryId): JsonResponse
    {
        try {
            $products = Product::with(['category', 'subcategory', 'brand', 'multiImages'])
                ->where('subcategory_id', $subcategoryId)
                ->where('status', 1)
                ->orderBy('product_name', 'asc')
                ->get();

            return response()->json([
                'status' => 200,
                'message' => 'Products retrieved successfully',
                'data' => $products
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to retrieve products',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get products by brand
     */
    public function getByBrand($brandId): JsonResponse
    {
        try {
            $products = Product::with(['category', 'subcategory', 'brand', 'multiImages'])
                ->where('brand_id', $brandId)
                ->where('status', 1)
                ->orderBy('product_name', 'asc')
                ->get();

            return response()->json([
                'status' => 200,
                'message' => 'Products retrieved successfully',
                'data' => $products
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to retrieve products',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
