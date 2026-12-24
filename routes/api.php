<?php

// Dùng chung session đăng nhập với web nên đi qua middleware "web" và "admin".

use App\Http\Controllers\Api\Admin\CategoryController;
use App\Http\Controllers\Internal\AiToolController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('api.admin.')->middleware(['web', 'admin'])->group(function () {
    Route::controller(CategoryController::class)->group(function () {
        Route::get('/categories', 'index')->name('categories.index');
        Route::post('/categories', 'store')->name('categories.store');
        Route::get('/categories/{id}', 'show')->whereNumber('id')->name('categories.show');
        Route::put('/categories/{id}', 'update')->whereNumber('id')->name('categories.update');
        Route::delete('/categories/{id}', 'destroy')->whereNumber('id')->name('categories.destroy');
        Route::get('/category-groups', 'groups')->name('category-groups.index');
    });
});

// Chỉ AI service gọi được: Bearer secret và context token (middleware ai.internal), không có session.
Route::controller(AiToolController::class)->prefix('internal/ai')->middleware(['throttle:300,1', 'ai.internal'])->group(function () {
    Route::post('/search_products', 'searchProducts');
    Route::post('/get_product_reviews', 'productReviews');
    Route::post('/check_voucher', 'checkVoucher');
    Route::post('/list_my_orders', 'listMyOrders');
    Route::post('/get_my_order', 'getMyOrder');
});
