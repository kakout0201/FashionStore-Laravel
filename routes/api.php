<?php

// Dùng chung session đăng nhập với web nên đi qua middleware "web" và "admin".

use App\Http\Controllers\Api\Admin\CategoryController;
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
