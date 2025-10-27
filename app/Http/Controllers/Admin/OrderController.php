<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ShippingAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Stripe\Stripe;
use Stripe\PaymentIntent;

class OrderController extends Controller
{
    public function createPaymentIntent(Request $request)
    {
        try {
            $request->validate([
                'amount' => 'required|numeric|min:0.50'
            ]);

            Stripe::setApiKey(config('services.stripe.secret'));

            $paymentIntent = PaymentIntent::create([
                'amount' => round($request->amount * 100), // Convert to cents
                'currency' => 'usd',
                'automatic_payment_methods' => [
                    'enabled' => true,
                ],
            ]);

            return response()->json([
                'status' => 200,
                'client_secret' => $paymentIntent->client_secret,
                'payment_intent_id' => $paymentIntent->id,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to create payment intent',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function placeOrder(Request $request)
    {
        try {
            $request->validate([
                'items' => 'required|array',
                'items.*.product_id' => 'required|exists:products,id',
                'items.*.product_name' => 'required|string',
                'items.*.quantity' => 'required|integer|min:1',
                'items.*.price' => 'required|numeric|min:0',
                'shipping_address' => 'required|array',
                'shipping_address.name' => 'required|string',
                'shipping_address.email' => 'required|email',
                'shipping_address.phone' => 'required|string',
                'shipping_address.address' => 'required|string',
                'shipping_address.city' => 'required|string',
                'shipping_address.state' => 'required|string',
                'shipping_address.zip_code' => 'required|string',
                'shipping_address.country' => 'required|string',
                'shipping_charge_id' => 'required|exists:shipping_charges,id',
                'shipping_cost' => 'required|numeric|min:0',
                'shipping_region' => 'nullable|string',
                'coupon_id' => 'nullable|exists:coupons,id',
                'coupon_code' => 'nullable|string',
                'discount' => 'nullable|numeric|min:0',
                'payment_method' => 'required|in:cash_on_delivery,stripe',
                'payment_intent_id' => 'required_if:payment_method,stripe',
            ]);

            DB::beginTransaction();

            // Calculate totals
            $subtotal = collect($request->items)->sum(function ($item) {
                return $item['price'] * $item['quantity'];
            });

            $tax = $subtotal * 0.03; // 3% tax
            $discount = $request->discount ?? 0;
            $shipping = $request->shipping_cost;
           
            $total = $subtotal + $tax + $shipping - $discount;

            // Generate order number
            $orderNumber = 'ORD-' . mt_rand(10000000, 99999999);
            $invoiceNo = 'INV-' . date('md') . mt_rand(100000, 999999);

            // Create order
            $order = Order::create([
                'user_id' => auth()->id(),
                'order_number' => $orderNumber,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'discount' => $discount,
                'shipping_cost' => $shipping,
                'shipping_charge_id' => $request->shipping_charge_id,
                'shipping_region' => $request->shipping_region,
                'coupon_id' => $request->coupon_id,
                'coupon_code' => $request->coupon_code,
                'total' => $total,
                'status' => 'pending',
                'payment_status' => $request->payment_method === 'stripe' ? 'paid' : 'pending',
                'payment_method' => $request->payment_method,
                'stripe_payment_intent_id' => $request->payment_intent_id,
                'invoice_no' => $invoiceNo,
                'order_date' => now(),
                'order_month' => now()->month,
                'order_year' => now()->year,
            ]);

            // Create order items
            foreach ($request->items as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'product_name' => $item['product_name'],
                    'product_color' => $item['product_color'] ?? null,
                    'product_size' => $item['product_size'] ?? null,
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'total' => $item['price'] * $item['quantity'],
                ]);
            }

            // Create shipping address
            ShippingAddress::create([
                'order_id' => $order->id,
                'name' => $request->shipping_address['name'],
                'email' => $request->shipping_address['email'],
                'phone' => $request->shipping_address['phone'],
                'address' => $request->shipping_address['address'],
                'city' => $request->shipping_address['city'],
                'state' => $request->shipping_address['state'],
                'zip_code' => $request->shipping_address['zip_code'],
                'country' => $request->shipping_address['country'],
                'notes' => $request->shipping_address['notes'] ?? null,
            ]);

            // Record coupon usage
            if ($request->coupon_id && auth()->check()) {
                \App\Models\CouponUsage::create([
                    'coupon_id' => $request->coupon_id,
                    'user_id' => auth()->id(),
                    'order_id' => $order->id,
                ]);
            }

            DB::commit();

            return response()->json([
                'status' => 201,
                'message' => 'Order placed successfully',
                'order_id' => $order->id,
                'order' => $order->load(['orderItems', 'shippingAddress', 'shippingCharge', 'coupon'])
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 500,
                'message' => 'Failed to place order',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Get user's orders
    public function getMyOrders(Request $request)
    {
        try {
            $orders = Order::with(['orderItems', 'shippingAddress', 'shippingCharge'])
                ->where('user_id', auth()->id())
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'status' => 200,
                'orders' => $orders
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to fetch orders',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Get single order details by ID by user
    public function getOrderById($id)
    {
        try {
            $order = Order::with(['orderItems.product', 'shippingAddress', 'shippingCharge'])
                ->findOrFail($id);

            // Check if user owns this order (if authenticated)
            if (auth()->check() && $order->user_id !== auth()->id()) {
                return response()->json([
                    'status' => 403,
                    'message' => 'Unauthorized'
                ], 403);
            }

            return response()->json([
                'status' => 200,
                'order' => $order
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 404,
                'message' => 'Order not found'
            ], 404);
        }
    }

    // Get single order details by ID by admin
    public function getAdminOrderById($id)
    {
        try {
            $order = Order::with(['orderItems.product', 'shippingAddress', 'shippingCharge'])
                ->findOrFail($id);
            return response()->json([
                'status' => 200,
                'order' => $order
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 404,
                'message' => 'Order not found'
            ], 404);
        }
    }

    // Update order status (Admin only)
    public function updateOrderStatus(Request $request, $id)
    {
        try {
            $request->validate([
                'status' => 'required|in:pending,confirmed,processing,shipped,delivered,cancelled'
            ]);

            $order = Order::findOrFail($id);
            $order->status = $request->status;

            // Update timestamp based on status
            switch ($request->status) {
                case 'confirmed':
                    $order->confirmed_date = now();
                    break;
                case 'processing':
                    $order->processing_date = now();
                    break;
                case 'shipped':
                    $order->shipped_date = now();
                    break;
                case 'delivered':
                    $order->delivered_date = now();
                    if ($order->payment_method === 'cash_on_delivery' && $order->payment_status === 'pending') {
                        $order->payment_status = 'paid';
                    }
                    break;
                case 'cancelled':
                    $order->cancel_date = now();
                    break;
            }

            $order->save();

            return response()->json([
                'status' => 200,
                'message' => 'Order status updated successfully',
                'order' => $order->load(['orderItems', 'shippingAddress', 'shippingCharge'])
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to update order status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Get all orders (Admin only)
    public function getAllOrders()
    {
        try {
            $orders = Order::with(['orderItems', 'shippingAddress', 'user', 'shippingCharge'])
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'status' => 200,
                'orders' => $orders
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to fetch orders',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Cancel order (Admin only)
    public function cancelOrder(Request $request, $id)
    {
        try {
            $request->validate([
                'reason' => 'required|string|max:500'
            ]);

            $order = Order::findOrFail($id);

            $order->status = 'cancelled';
            $order->cancel_date = now();
            $order->return_reason = $request->reason;
            $order->save();

            return response()->json([
                'status' => 200,
                'message' => 'Order cancelled successfully',
                'order' => $order->load(['orderItems', 'shippingAddress', 'shippingCharge'])
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to cancel order',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
