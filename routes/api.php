<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ContactController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SubCategoryController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\admin\CouponController;
use App\Http\Controllers\admin\OrderController;
use App\Http\Controllers\admin\ShippingController;
use App\Http\Controllers\admin\SliderController;
use App\Http\Controllers\Admin\VisitorController;
use App\Http\Controllers\admin\WishlistController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\front\ProductController as FrontProductController;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');


Route::get('/getvisitor', [VisitorController::class, 'GetVisitorDetails']);
Route::post('/postcontact', [ContactController::class, 'PostContactDetails']);


// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

// Protected routes
Route::middleware('auth:api')->group(
    function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);

        // Admin routes
        Route::prefix('admin')->middleware('admin')->group(function () {
            Route::get('/dashboard', [AdminController::class, 'dashboard']);
            Route::get('/users', [AdminController::class, 'getAllUsers']);
            Route::delete('/users/{id}', [AdminController::class, 'deleteUser']);

            // Admin Profile Routes
            Route::get('/profile', [AdminController::class, 'profile']);
            Route::post('/profile', [AdminController::class, 'updateProfile']);

            //production
            Route::get('/products/search', [SliderController::class, 'search']);
            Route::apiResource('categories', CategoryController::class);
            Route::apiResource('subcategories', SubCategoryController::class);
            Route::get('categories/{categoryId}/subcategories', [SubCategoryController::class, 'getByCategory']);
            Route::apiResource('brands', BrandController::class);
            Route::apiResource('products', ProductController::class);
            // Order Management (Admin)
            Route::get('/orders', [OrderController::class, 'getAllOrders']);
            Route::get('/orders/{id}', [OrderController::class, 'getAdminOrderById']);
            Route::put('/orders/{id}/status', [OrderController::class, 'updateOrderStatus']);
            Route::put('/orders/{id}/cancel', [OrderController::class, 'cancelOrder']);
            //shipping
            Route::get('/shipping-charges', [ShippingController::class, 'index']);
            Route::get('/shipping-charges/{id}', [ShippingController::class, 'show']);
            Route::post('/shipping-charges', [ShippingController::class, 'store']);
            Route::put('/shipping-charges/{id}', [ShippingController::class, 'update']);
            Route::delete('/shipping-charges/{id}', [ShippingController::class, 'destroy']);
            Route::post('/shipping-charges/{id}/toggle-status', [ShippingController::class, 'toggleStatus']);

            //coupon
            Route::get('/coupons', [CouponController::class, 'index']);
            Route::post('/coupons', [CouponController::class, 'store']);
            Route::put('/coupons/{id}', [CouponController::class, 'update']);
            Route::delete('/coupons/{id}', [CouponController::class, 'destroy']);
            Route::post('/coupons/{id}/toggle-status', [CouponController::class, 'toggleStatus']);

            //slider
            Route::get('/sliders', [SliderController::class, 'index']);
            Route::get('/sliders/{id}', [SliderController::class, 'show']);
            Route::post('/sliders', [SliderController::class, 'store']);
            Route::put('/sliders/{id}', [SliderController::class, 'update']);
            Route::delete('/sliders/{id}', [SliderController::class, 'destroy']);
            // Route::get('/products/search', [SliderController::class, 'search']);
        });

        // User routes
        Route::prefix('user')->middleware('user')->group(function () {
            Route::get('/dashboard', [UserController::class, 'dashboard']);
            Route::get('/profile', [UserController::class, 'profile']);
            Route::post('/profile', [UserController::class, 'updateProfile']);
        });
        Route::post('/create-payment-intent', [OrderController::class, 'createPaymentIntent']);
        Route::post('/place-order', [OrderController::class, 'placeOrder']);
        Route::get('/my-orders', [OrderController::class, 'getMyOrders']);
        Route::get('/orders/{id}', [OrderController::class, 'getOrderById']);
    }
);
// Frontpart route
Route::get('/get-featureproducts', [FrontProductController::class, 'getFeatured']);
Route::get('/get-hotdeals', [FrontProductController::class, 'getHotDeals']);
Route::get('/get-specialdeals', [FrontProductController::class, 'getSpecialDeals']);
Route::get('/get-categories', [FrontProductController::class, 'getCategories']);
Route::get('/get-subcategories', [FrontProductController::class, 'getSubCategories']);
Route::get('/get-brands', [FrontProductController::class, 'getBrands']);
Route::get('/get-products', [FrontProductController::class, 'getProducts']);
Route::get('/get-2products', [FrontProductController::class, 'get2Products']);
Route::get('/get-product/{id}', [FrontProductController::class, 'getProductById']);
Route::get('/frontend/sliders', [FrontProductController::class, 'getSliders']);


Route::post('/coupon/apply', [CouponController::class, 'applyCoupon']);
Route::get('/shipping-charges', [ShippingController::class, 'applyCharge']);
Route::post('/wishlist', [WishlistController::class, 'store']);
Route::delete('/wishlist/{productId}', [WishlistController::class, 'destroy']);
Route::get('/wishlist/check/{productId}', [WishlistController::class, 'check']);
Route::get('/wishlist', [WishlistController::class, 'index']);
Route::get('/wishlist/count', [WishlistController::class, 'count']);
