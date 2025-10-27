<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    /**
     * Display a listing of categories
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Category::orderBy('created_at', 'desc');

            // Search functionality
            if ($request->has('search')) {
                $search = $request->search;
                $query->where('category_name', 'like', "%{$search}%")
                    ->orWhere('category_slug', 'like', "%{$search}%");
            }

            // Pagination
            $perPage = $request->get('per_page', 15);
            $categories = $query->paginate($perPage);

            // Transform categories to ensure proper image URLs
            $transformedCategories = $categories->getCollection()->map(function ($category) {
                // Ensure image URL is absolute
                if ($category->category_img && !str_starts_with($category->category_img, 'http')) {
                    $category->category_img = asset('storage/categories/' . basename($category->category_img));
                }
                return $category;
            });

            return response()->json([
                'status' => 200,
                'message' => 'Categories retrieved successfully',
                'data' => $transformedCategories,
                'meta' => [
                    'current_page' => $categories->currentPage(),
                    'last_page' => $categories->lastPage(),
                    'per_page' => $categories->perPage(),
                    'total' => $categories->total(),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to retrieve categories',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created category
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'category_name' => 'required|string|max:255|unique:categories,category_name',
                'category_slug' => 'nullable|string|max:255|unique:categories,category_slug',
                'category_img' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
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
            if (empty($data['category_slug'])) {
                $data['category_slug'] = $this->generateUniqueSlug($data['category_name']);
            } else {
                $data['category_slug'] = Str::slug($data['category_slug']);
            }

            // Handle image upload
            if ($request->hasFile('category_img')) {
                $image = $request->file('category_img');
                $imageName = time() . '_' . Str::random(10) . '.' . $image->getClientOriginalExtension();
                $imagePath = $image->storeAs('categories', $imageName, 'public');

                // Store the full URL for API consumption
                $data['category_img'] = asset('storage/' . $imagePath);
            }

            $category = Category::create($data);

            return response()->json([
                'status' => 201,
                'message' => 'Category created successfully',
                'data' => $category
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to create category',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified category
     */
    public function show($id): JsonResponse
    {
        try {
            $category = Category::findOrFail($id);

            return response()->json([
                'status' => 200,
                'message' => 'Category retrieved successfully',
                'data' => $category
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 404,
                'message' => 'Category not found',
                'error' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Update the specified category
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $category = Category::findOrFail($id);

            $validator = Validator::make($request->all(), [
                'category_name' => 'required|string|max:255|unique:categories,category_name,' . $id,
                'category_slug' => 'nullable|string|max:255|unique:categories,category_slug,' . $id,
                'category_img' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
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
            if (isset($data['category_slug'])) {
                if (empty($data['category_slug'])) {
                    // If slug is empty, generate from name
                    $data['category_slug'] = $this->generateUniqueSlug($data['category_name'], $id);
                } else {
                    $data['category_slug'] = Str::slug($data['category_slug']);
                }
            } elseif (isset($data['category_name']) && $data['category_name'] !== $category->category_name) {
                // If name changed but no slug provided, update slug from name
                $data['category_slug'] = $this->generateUniqueSlug($data['category_name'], $id);
            }

            // Handle image upload
            if ($request->hasFile('category_img')) {
                $image = $request->file('category_img');
                $imageName = time() . '_' . Str::random(10) . '.' . $image->getClientOriginalExtension();
                $imagePath = $image->storeAs('categories', $imageName, 'public');

                $data['category_img'] = url(Storage::url($imagePath));
            }

            $category->update($data);

            return response()->json([
                'status' => 200,
                'message' => 'Category updated successfully',
                'data' => $category
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to update category',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified category
     */
    public function destroy($id): JsonResponse
    {
        try {
            $category = Category::findOrFail($id);

            // Delete the image file if it exists
            if ($category->category_img) {
                $this->deleteImage($category->category_img);
            }

            $category->delete();

            return response()->json([
                'status' => 200,
                'message' => 'Category deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to delete category',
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
                $fullPath = 'categories/' . $filename;

                // Delete from public disk
                if (Storage::disk('public')->exists($fullPath)) {
                    Storage::disk('public')->delete($fullPath);
                }
            }
        } catch (\Exception $e) {
            // Log error but don't throw - we don't want image deletion to prevent category deletion
            \Log::warning('Failed to delete category image: ' . $e->getMessage());
        }
    }

    /**
     * Generate unique slug from category name
     */
    private function generateUniqueSlug($name, $excludeId = null): string
    {
        $baseSlug = Str::slug($name);
        $slug = $baseSlug;
        $counter = 1;

        while (true) {
            $query = Category::where('category_slug', $slug);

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
