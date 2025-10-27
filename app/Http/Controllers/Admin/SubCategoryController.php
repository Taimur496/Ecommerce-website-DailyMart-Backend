<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SubCategory;
use Illuminate\Http\Request;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class SubCategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        try {
            $query = SubCategory::with('category')->orderBy('created_at', 'desc');

            // Search functionality
            if ($request->has('search')) {
                $search = $request->search;
                $query->where('subcategory_name', 'like', "%{$search}%")
                    ->orWhere('subcategory_slug', 'like', "%{$search}%")
                    ->orWhereHas('category', function ($q) use ($search) {
                        $q->where('category_name', 'like', "%{$search}%");
                    });
            }

            // Filter by category
            if ($request->has('category_id')) {
                $query->where('category_id', $request->category_id);
            }

            // Pagination
            $perPage = $request->get('per_page', 15);
            $subcategories = $query->paginate($perPage);

            return response()->json([
                'status' => 200,
                'message' => 'Subcategories retrieved successfully',
                'data' => $subcategories->items(), // Return just the items array
                'meta' => [
                    'current_page' => $subcategories->currentPage(),
                    'last_page' => $subcategories->lastPage(),
                    'per_page' => $subcategories->perPage(),
                    'total' => $subcategories->total(),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to retrieve subcategories',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created subcategory
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'category_id' => 'required|exists:categories,id',
                'subcategory_name' => 'required|string|max:255|unique:sub_categories,subcategory_name',
                'subcategory_slug' => 'nullable|string|max:255|unique:sub_categories,subcategory_slug',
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
            if (empty($data['subcategory_slug'])) {
                $data['subcategory_slug'] = $this->generateUniqueSlug($data['subcategory_name']);
            } else {
                $data['subcategory_slug'] = Str::slug($data['subcategory_slug']);
            }

            $subcategory = SubCategory::create($data);

            // Load category relationship for response
            $subcategory->load('category');

            return response()->json([
                'status' => 201,
                'message' => 'Subcategory created successfully',
                'data' => $subcategory
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to create subcategory',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified subcategory
     */
    public function show($id): JsonResponse
    {
        try {
            $subcategory = SubCategory::with('category')->findOrFail($id);

            return response()->json([
                'status' => 200,
                'message' => 'Subcategory retrieved successfully',
                'data' => $subcategory
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 404,
                'message' => 'Subcategory not found',
                'error' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Update the specified subcategory
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $subcategory = SubCategory::findOrFail($id);

            $validator = Validator::make($request->all(), [
                'category_id' => 'required|exists:categories,id',
                'subcategory_name' => 'required|string|max:255|unique:sub_categories,subcategory_name,' . $id,
                'subcategory_slug' => 'nullable|string|max:255|unique:sub_categories,subcategory_slug,' . $id,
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
            if (isset($data['subcategory_slug'])) {
                if (empty($data['subcategory_slug'])) {
                    // If slug is empty, generate from name
                    $data['subcategory_slug'] = $this->generateUniqueSlug($data['subcategory_name'], $id);
                } else {
                    $data['subcategory_slug'] = Str::slug($data['subcategory_slug']);
                }
            } elseif (isset($data['subcategory_name']) && $data['subcategory_name'] !== $subcategory->subcategory_name) {
                // If name changed but no slug provided, update slug from name
                $data['subcategory_slug'] = $this->generateUniqueSlug($data['subcategory_name'], $id);
            }

            $subcategory->update($data);

            // Refresh the model to get updated relationships
            $subcategory->load('category');

            return response()->json([
                'status' => 200,
                'message' => 'Subcategory updated successfully',
                'data' => $subcategory
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to update subcategory',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified subcategory
     */
    public function destroy($id): JsonResponse
    {
        try {
            $subcategory = SubCategory::findOrFail($id);
            $subcategory->delete();

            return response()->json([
                'status' => 200,
                'message' => 'Subcategory deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to delete subcategory',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get subcategories by category
     */
    public function getByCategory($categoryId): JsonResponse
    {
        try {
            $subcategories = SubCategory::where('category_id', $categoryId)
                ->orderBy('subcategory_name', 'asc')
                ->get();

            return response()->json([
                'status' => 200,
                'message' => 'Subcategories retrieved successfully',
                'data' => $subcategories
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to retrieve subcategories',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate unique slug from subcategory name
     */
    private function generateUniqueSlug($name, $excludeId = null): string
    {
        $baseSlug = Str::slug($name);
        $slug = $baseSlug;
        $counter = 1;

        while (true) {
            $query = SubCategory::where('subcategory_slug', $slug);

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
