<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CouponController extends Controller
{
    // Apply/Validate coupon
    public function applyCoupon(Request $request)
    {
        try {
            $request->validate([
                'code' => 'required|string',
                'subtotal' => 'required|numeric|min:0',
                'product_ids' => 'nullable|array',
            ]);

            $coupon = Coupon::where('code', strtoupper($request->code))->first();

            if (!$coupon) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid coupon code'
                ], 404);
            }

            // Check if coupon is valid
            if (!$coupon->isValid()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'This coupon has expired or is no longer available'
                ], 400);
            }

            // Check if user can use this coupon
            if (auth()->check() && !$coupon->canUseByUser(auth()->id())) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You have already used this coupon'
                ], 400);
            }

            // Check minimum order value
            if ($request->subtotal < $coupon->min_order_value) {
                return response()->json([
                    'status' => 'error',
                    'message' => "Minimum order value of $" . number_format($coupon->min_order_value, 2) . " required"
                ], 400);
            }

            // Calculate discount
            $productIds = $request->product_ids ?? [];
            $discount = $coupon->calculateDiscount($request->subtotal, $productIds);

            if ($discount <= 0) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'This coupon is not applicable to your cart items'
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Coupon applied successfully',
                'coupon' => [
                    'id' => $coupon->id,
                    'code' => $coupon->code,
                    'type' => $coupon->type,
                    'value' => $coupon->value,
                    'discount' => $discount,
                    'free_shipping' => $coupon->type === 'free_shipping',
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to apply coupon',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Admin: Get all coupons
    public function index()
    {
        try {
            $coupons = Coupon::withCount('couponUsages')
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'status' => 'success',
                'data' => $coupons
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch coupons'
            ], 500);
        }
    }

    // Admin: Create coupon
    public function store(Request $request)
    {
        try {
            $request->validate([
                'code' => 'required|string|unique:coupons,code',
                'type' => 'required|in:percentage,fixed,free_shipping',
                'value' => 'required|numeric|min:0',
                'min_order_value' => 'nullable|numeric|min:0',
                'max_discount' => 'nullable|numeric|min:0',
                'usage_limit' => 'nullable|integer|min:1',
                'usage_per_user' => 'nullable|integer|min:1',
                'start_date' => 'nullable|date',
                'expiry_date' => 'nullable|date|after:start_date',
                'product_ids' => 'nullable|array',
                'description' => 'nullable|string',
            ]);

            $coupon = Coupon::create([
                'code' => strtoupper($request->code),
                'type' => $request->type,
                'value' => $request->value,
                'min_order_value' => $request->min_order_value ?? 0,
                'max_discount' => $request->max_discount,
                'usage_limit' => $request->usage_limit,
                'usage_per_user' => $request->usage_per_user ?? 1,
                'start_date' => $request->start_date,
                'expiry_date' => $request->expiry_date,
                'product_ids' => $request->product_ids,
                'description' => $request->description,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Coupon created successfully',
                'data' => $coupon
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create coupon',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Admin: Update coupon
    public function update(Request $request, $id)
    {
        try {
            $coupon = Coupon::findOrFail($id);

            $request->validate([
                'code' => 'sometimes|string|unique:coupons,code,' . $id,
                'type' => 'sometimes|in:percentage,fixed,free_shipping',
                'value' => 'sometimes|numeric|min:0',
                'min_order_value' => 'nullable|numeric|min:0',
                'max_discount' => 'nullable|numeric|min:0',
                'usage_limit' => 'nullable|integer|min:1',
                'usage_per_user' => 'nullable|integer|min:1',
                'is_active' => 'sometimes|boolean',
                'start_date' => 'nullable|date',
                'expiry_date' => 'nullable|date',
                'product_ids' => 'nullable|array',
                'description' => 'nullable|string',
            ]);

            $coupon->update($request->all());

            return response()->json([
                'status' => 'success',
                'message' => 'Coupon updated successfully',
                'data' => $coupon
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update coupon'
            ], 500);
        }
    }

    // Admin: Delete coupon
    public function destroy($id)
    {
        try {
            $coupon = Coupon::findOrFail($id);
            $coupon->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Coupon deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete coupon'
            ], 500);
        }
    }

    // Admin: Toggle coupon status
    public function toggleStatus($id)
    {
        try {
            $coupon = Coupon::findOrFail($id);
            $coupon->is_active = !$coupon->is_active;
            $coupon->save();

            return response()->json([
                'status' => 'success',
                'message' => 'Coupon status updated successfully',
                'data' => $coupon
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to toggle status'
            ], 500);
        }
    }
}
