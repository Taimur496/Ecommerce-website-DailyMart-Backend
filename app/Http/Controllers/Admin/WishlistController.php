<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Wishlist;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    // Get all wishlist items
    public function index(Request $request)
    {
        try {
            $wishlists = Wishlist::with('product')
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'status' => 'success',
                'wishlists' => $wishlists
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch wishlist'
            ], 500);
        }
    }

    // Get wishlist count
    public function count(Request $request)
    {
        try {
            $count = Wishlist::count();

            return response()->json([
                'status' => 'success',
                'count' => $count
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch wishlist count'
            ], 500);
        }
    }

    // Add to wishlist
    public function store(Request $request)
    {
        try {
            $request->validate([
                'product_id' => 'required|exists:products,id'
            ]);

            $existing = Wishlist::where('product_id', $request->product_id)
                ->first();

            if ($existing) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Product already in wishlist'
                ], 400);
            }

            $wishlist = Wishlist::create([
                'product_id' => $request->product_id,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Added to wishlist'
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to add to wishlist'
            ], 500);
        }
    }

    // Remove from wishlist
    public function destroy(Request $request, $productId)
    {
        try {
            Wishlist::where('product_id', $productId)
                ->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Removed from wishlist'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to remove from wishlist'
            ], 500);
        }
    }

    // Check if product is in wishlist
    public function check(Request $request, $productId)
    {
        try {
            $exists = Wishlist::where('product_id', $productId)
                ->exists();

            return response()->json([
                'status' => 'success',
                'inWishlist' => $exists
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to check wishlist'
            ], 500);
        }
    }
}
