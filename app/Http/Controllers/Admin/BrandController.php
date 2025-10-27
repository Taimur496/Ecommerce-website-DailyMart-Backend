<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class BrandController extends Controller
{
    /**
     * Display a listing of brands
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Brand::orderBy('created_at', 'desc');

            // Search functionality
            if ($request->has('search')) {
                $search = $request->search;
                $query->where('brand_name', 'like', "%{$search}%")
                    ->orWhere('brand_slug', 'like', "%{$search}%");
            }

            // Pagination
            $perPage = $request->get('per_page', 15);
            $brands = $query->paginate($perPage);

            // Transform brands to ensure proper image URLs
            $transformedBrands = $brands->getCollection()->map(function ($brand) {
                // Ensure image URL is absolute
                if ($brand->brand_img && !str_starts_with($brand->brand_img, 'http')) {
                    $brand->brand_img = asset('storage/brands/' . basename($brand->brand_img));
                }
                return $brand;
            });

            return response()->json([
                'status' => 200,
                'message' => 'Brands retrieved successfully',
                'data' => $transformedBrands,
                'meta' => [
                    'current_page' => $brands->currentPage(),
                    'last_page' => $brands->lastPage(),
                    'per_page' => $brands->perPage(),
                    'total' => $brands->total(),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to retrieve brands',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created brand
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'brand_name' => 'required|string|max:255|unique:brands,brand_name',
                'brand_slug' => 'nullable|string|max:255|unique:brands,brand_slug',
                'brand_img' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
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
            if (empty($data['brand_slug'])) {
                $data['brand_slug'] = $this->generateUniqueSlug($data['brand_name']);
            } else {
                $data['brand_slug'] = Str::slug($data['brand_slug']);
            }

            // Handle image upload
            if ($request->hasFile('brand_img')) {
                $image = $request->file('brand_img');
                $imageName = time() . '_' . Str::random(10) . '.' . $image->getClientOriginalExtension();
                $imagePath = $image->storeAs('brands', $imageName, 'public');

                // Store the full URL for API consumption
                $data['brand_img'] = asset('storage/' . $imagePath);
            }

            $brand = Brand::create($data);

            return response()->json([
                'status' => 201,
                'message' => 'Brand created successfully',
                'data' => $brand
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to create brand',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified brand
     */
    public function show($id): JsonResponse
    {
        try {
            $brand = Brand::findOrFail($id);

            return response()->json([
                'status' => 200,
                'message' => 'Brand retrieved successfully',
                'data' => $brand
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 404,
                'message' => 'Brand not found',
                'error' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Update the specified brand
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $brand = Brand::findOrFail($id);

            $validator = Validator::make($request->all(), [
                'brand_name' => 'required|string|max:255|unique:brands,brand_name,' . $id,
                'brand_slug' => 'nullable|string|max:255|unique:brands,brand_slug,' . $id,
                'brand_img' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 422,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $data = $request->all();

            // Update slug handling
            if (isset($data['brand_slug'])) {
                if (empty($data['brand_slug'])) {
                    // If slug is empty, generate from name
                    $data['brand_slug'] = $this->generateUniqueSlug($data['brand_name'], $id);
                } else {
                    $data['brand_slug'] = Str::slug($data['brand_slug']);
                }
            } elseif (isset($data['brand_name']) && $data['brand_name'] !== $brand->brand_name) {
                // If name changed but no slug provided, update slug from name
                $data['brand_slug'] = $this->generateUniqueSlug($data['brand_name'], $id);
            }

            // Handle image upload
            if ($request->hasFile('brand_img')) {
                // Delete old image if exists
                if ($brand->brand_img) {
                    $this->deleteImage($brand->brand_img);
                }

                $image = $request->file('brand_img');
                $imageName = time() . '_' . Str::random(10) . '.' . $image->getClientOriginalExtension();
                $imagePath = $image->storeAs('brands', $imageName, 'public');

                $data['brand_img'] = asset('storage/' . $imagePath);
            }

            $brand->update($data);

            return response()->json([
                'status' => 200,
                'message' => 'Brand updated successfully',
                'data' => $brand
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to update brand',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified brand
     */
    public function destroy($id): JsonResponse
    {
        try {
            $brand = Brand::findOrFail($id);

            // Delete the image file if it exists
            if ($brand->brand_img) {
                $this->deleteImage($brand->brand_img);
            }

            $brand->delete();

            return response()->json([
                'status' => 200,
                'message' => 'Brand deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to delete brand',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Helper method to delete image file
     */
    private function deleteImage($imagePath): void
    {
        try {
            if ($imagePath) {
                // Extract filename from URL path
                $filename = basename(parse_url($imagePath, PHP_URL_PATH));
                $fullPath = 'brands/' . $filename;

                // Delete from public disk
                if (Storage::disk('public')->exists($fullPath)) {
                    Storage::disk('public')->delete($fullPath);
                }
            }
        } catch (\Exception $e) {
            // Log error but don't throw - we don't want image deletion to prevent brand deletion
            \Log::warning('Failed to delete brand image: ' . $e->getMessage());
        }
    }

    /**
     * Generate unique slug from brand name
     */
    private function generateUniqueSlug($name, $excludeId = null): string
    {
        $baseSlug = Str::slug($name);
        $slug = $baseSlug;
        $counter = 1;

        while (true) {
            $query = Brand::where('brand_slug', $slug);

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
}
