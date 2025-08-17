<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\AuthController;

// 👉 Anyone can access these routes
Route::group(['prefix' => 'auth'], function () {
    Route::post('login', [AuthController::class, 'login'])->name('auth.login');
    Route::post('register', [AuthController::class, 'register'])->name('auth.register');
});

Route::post('email/verification-notification', [EmailVerificationController::class, 'send'])
    ->middleware('authenticated')
    ->name('verification.send');
Route::get('email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware('signed')
    ->name('verification.verify');
Route::get('email/verification-status', [EmailVerificationController::class, 'status'])
    ->middleware('authenticated')
    ->name('verification.status');

// 👉 Only authenticated users can access these routes
Route::group([
    'middleware' => 'authenticated',
], function () {
    // 👉 Auth
    Route::group(['prefix' => 'auth'], function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::post('refresh', [AuthController::class, 'refresh'])->name('auth.refresh');
        Route::get('me', [AuthController::class, 'me'])->name('auth.me');
    });

    // 👉 Masterdata
    Route::get('roles/permissions', [RoleController::class, 'permissions'])->name('roles.permissions');
    Route::apiResource('roles', RoleController::class);
    Route::apiResource('users', UserController::class);

    // 👉 Content
    Route::apiResource('categories', CategoryController::class);
    Route::apiResource('posts', PostController::class);
    Route::apiResource('bookmarks', BookmarkController::class);
});
