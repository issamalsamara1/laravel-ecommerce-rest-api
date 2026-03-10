<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->name('api.v1.')
    ->group(function (): void {
        Route::post('auth/register', [\App\Http\Controllers\Api\V1\AuthController::class, 'register'])
            ->name('auth.register');
        Route::post('auth/login', [\App\Http\Controllers\Api\V1\AuthController::class, 'login'])
            ->name('auth.login');

        Route::middleware('auth:sanctum')->group(function (): void {
            Route::get('auth/me', [\App\Http\Controllers\Api\V1\AuthController::class, 'me'])
                ->name('auth.me');
            Route::post('auth/logout', [\App\Http\Controllers\Api\V1\AuthController::class, 'logout'])
                ->name('auth.logout');

            Route::apiResource('products', \App\Http\Controllers\Api\V1\ProductController::class)
                ->middleware('admin')
                ->except(['index', 'show']);

            Route::apiResource('products', \App\Http\Controllers\Api\V1\ProductController::class)
                ->only(['index', 'show']);

            Route::apiResource('categories', \App\Http\Controllers\Api\V1\CategoryController::class)
                ->middleware('admin')
                ->except(['index', 'show']);

            Route::apiResource('categories', \App\Http\Controllers\Api\V1\CategoryController::class)
                ->only(['index', 'show']);

            Route::apiResource('tags', \App\Http\Controllers\Api\V1\TagController::class)
                ->middleware('admin')
                ->except(['index', 'show']);

            Route::apiResource('tags', \App\Http\Controllers\Api\V1\TagController::class)
                ->only(['index', 'show']);

            // Cart & orders
            Route::get('cart', [\App\Http\Controllers\Api\V1\CartController::class, 'index'])
                ->name('cart.index');
            Route::post('cart/products/{product}', [\App\Http\Controllers\Api\V1\CartController::class, 'store'])
                ->name('cart.add');
            Route::patch('cart/items/{cartItem}', [\App\Http\Controllers\Api\V1\CartController::class, 'update'])
                ->name('cart.update');
            Route::delete('cart/items/{cartItem}', [\App\Http\Controllers\Api\V1\CartController::class, 'destroy'])
                ->name('cart.remove');
            Route::delete('cart', [\App\Http\Controllers\Api\V1\CartController::class, 'clear'])
                ->name('cart.clear');

            Route::get('orders', [\App\Http\Controllers\Api\V1\OrderController::class, 'index'])
                ->name('orders.index');
            Route::post('orders', [\App\Http\Controllers\Api\V1\OrderController::class, 'store'])
                ->name('orders.store');
            Route::get('orders/{order}', [\App\Http\Controllers\Api\V1\OrderController::class, 'show'])
                ->name('orders.show');
            Route::patch('orders/{order}/status', [\App\Http\Controllers\Api\V1\OrderController::class, 'updateStatus'])
                ->middleware('admin')
                ->name('orders.update-status');

            // Payments
            Route::post('orders/{order}/payments/stripe-intent', [\App\Http\Controllers\Api\V1\PaymentController::class, 'createIntent'])
                ->name('payments.stripe-intent');
        });
    });

// Webhooks (do not require auth)
Route::post('v1/webhooks/stripe', [\App\Http\Controllers\Api\V1\PaymentController::class, 'stripeWebhook'])
    ->name('api.v1.webhooks.stripe');
