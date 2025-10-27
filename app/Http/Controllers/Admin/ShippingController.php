<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\ShippingCharge;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ShippingController extends Controller
{
    // Get all shipping charges
    public function applyCharge()
    {
        $shippingCharges = ShippingCharge::orderBy('created_at', 'desc')->get();

        return response()->json([
            'status' => 'success',
            'data' => $shippingCharges
        ]);
    }

    public function index()
    {
        $shippingCharges = ShippingCharge::orderBy('created_at', 'desc')->get();

        return response()->json([
            'status' => 'success',
            'data' => $shippingCharges
        ]);
    }

    // Get single shipping charge
    public function show($id)
    {
        $shippingCharge = ShippingCharge::find($id);

        if (!$shippingCharge) {
            return response()->json([
                'status' => 'error',
                'message' => 'Shipping charge not found'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $shippingCharge
        ]);
    }

    // Create new shipping charge
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'region' => 'nullable|string|max:255',
            'charge' => 'required|numeric|min:0',
            'min_order_value' => 'nullable|numeric|min:0',
            'free_shipping_threshold' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $shippingCharge = ShippingCharge::create($request->all());

        return response()->json([
            'status' => 'success',
            'message' => 'Shipping charge created successfully',
            'data' => $shippingCharge
        ], 201);
    }

    // Update shipping charge
    public function update(Request $request, $id)
    {
        $shippingCharge = ShippingCharge::find($id);

        if (!$shippingCharge) {
            return response()->json([
                'status' => 'error',
                'message' => 'Shipping charge not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'region' => 'nullable|string|max:255',
            'charge' => 'required|numeric|min:0',
            'min_order_value' => 'nullable|numeric|min:0',
            'free_shipping_threshold' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $shippingCharge->update($request->all());

        return response()->json([
            'status' => 'success',
            'message' => 'Shipping charge updated successfully',
            'data' => $shippingCharge
        ]);
    }

    // Delete shipping charge
    public function destroy($id)
    {
        $shippingCharge = ShippingCharge::find($id);

        if (!$shippingCharge) {
            return response()->json([
                'status' => 'error',
                'message' => 'Shipping charge not found'
            ], 404);
        }

        $shippingCharge->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Shipping charge deleted successfully'
        ]);
    }

    // Toggle active status
    public function toggleStatus($id)
    {
        $shippingCharge = ShippingCharge::find($id);

        if (!$shippingCharge) {
            return response()->json([
                'status' => 'error',
                'message' => 'Shipping charge not found'
            ], 404);
        }

        $shippingCharge->is_active = !$shippingCharge->is_active;
        $shippingCharge->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Status updated successfully',
            'data' => $shippingCharge
        ]);
    }
}
