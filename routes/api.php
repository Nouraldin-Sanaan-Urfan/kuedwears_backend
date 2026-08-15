<?php

use App\Http\Controllers\User\Auth\ChangePasswordController;
use App\Http\Controllers\User\Auth\ForgotPasswordController;
use App\Http\Controllers\User\Auth\LoginController;
use App\Http\Controllers\User\Auth\LogoutController;
use App\Http\Controllers\User\Auth\RegisterController;
use App\Http\Controllers\User\Cart\CartController;
use App\Http\Controllers\User\Favorite\FavoriteController;
use App\Http\Controllers\User\Home\HomeController;
use App\Http\Controllers\User\Order\OrderController;
use App\Http\Controllers\User\Profile\DeleteAccount;
use Illuminate\Support\Facades\Route;
use Illuminate\Routing\Middleware\ThrottleRequests;
use App\Http\Controllers\User\City\CityController;
use App\Http\Controllers\User\Coupon\CouponController;


Route::prefix('auth')->group(function () {
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:1000,1440');
    Route::post('/register/verify-otp', [RegisterController::class, 'verifyOtp']);
    Route::post('/login', [LoginController::class, 'login']);

    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendOtp'])->middleware('throttle:3,1440');
    Route::post('/forgot-password/verify-otp', [ForgotPasswordController::class, 'verifyOtp']);
    Route::post('/forgot-password/reset', [ForgotPasswordController::class, 'resetPassword']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [LogoutController::class, 'logout']);
        Route::post('/change-password', [ChangePasswordController::class, 'changePassword']);
    });
});

Route::prefix('home')->group(function () {
    Route::get('/most-sold-items', [HomeController::class, 'mostSoldItems']);
    Route::get('/', [HomeController::class, 'home']);
    Route::get('/items', [HomeController::class, 'getItems']);
    Route::get('/item', [HomeController::class, 'getItem']);
    Route::get('/cities', [CityController::class, 'index']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::prefix('cart')->group(function () {
        Route::get('/', [CartController::class, 'showCart']);
        Route::post('/items', [CartController::class, 'addCartItem']);
        Route::patch('/items', [CartController::class, 'updateCartItem']);
        Route::delete('/items', [CartController::class, 'deleteCartItem']);
        Route::delete('/', [CartController::class, 'deleteCart']);
        Route::post('/coupon', [CouponController::class, 'validate']);
    });

    Route::prefix('orders')->group(function () {
        Route::post('/', [OrderController::class, 'createOrder']);
        Route::get('/', [OrderController::class, 'getOrders']);
        Route::delete('/', [OrderController::class, 'deleteOrder']);
        Route::get('/active', [OrderController::class, 'getActiveOrders']);
        Route::get('/history', [OrderController::class, 'getOrderHistory']);
    });

    Route::prefix('favorites')->group(function () {
        Route::get('/', [FavoriteController::class, 'showFavorites']);
        Route::post('/toggle', [FavoriteController::class, 'toggleFavorite']);
    });

    Route::prefix('profile')->group(function () {
        Route::post('delete', [DeleteAccount::class, 'requestDeleteOtp'])
            ->middleware('throttle:3,1440');
        Route::post('delete/verify', [DeleteAccount::class, 'verifyAndDeleteAccount'])
            ->middleware('throttle:3,1440');
            // throattle is 5 requests per minute and 10 requests per hour
    });
});
