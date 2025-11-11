<?php

use App\Http\Controllers\Api\V1\AnalyticsController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CommentController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\PostController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::prefix('auth')->group(function (): void {
        Route::post('register', [AuthController::class, 'register'])
            ->middleware('throttle:public-api');
        Route::post('login', [AuthController::class, 'login'])
            ->middleware('throttle:public-api');
        Route::post('logout', [AuthController::class, 'logout'])
            ->middleware('auth:api');
        Route::post('refresh', [AuthController::class, 'refresh'])
            ->middleware('auth:api');
        Route::get('me', [AuthController::class, 'me'])
            ->middleware('auth:api');
        Route::get('verify-email/{id}/{hash}', [AuthController::class, 'verifyEmail'])
            ->middleware('signed')
            ->name('auth.verify');
        Route::post('email/resend', [AuthController::class, 'resendVerification'])
            ->middleware('throttle:public-api');
    });
    Route::middleware('auth:api')->group(function (): void {
        Route::get('meta/roles', [RoleController::class, 'roles'])
            ->middleware('throttle:public-api');

        Route::prefix('users')->middleware('role:admin')->group(function (): void {
            Route::post('{user}/roles', [RoleController::class, 'syncUserRoles']);
        });

        Route::prefix('posts')->group(function (): void {
            Route::get('/', [PostController::class, 'index'])
                ->middleware('throttle:public-api');
            Route::get('{post}', [PostController::class, 'show'])
                ->middleware('throttle:public-api');
            Route::get('{post}/comments', [CommentController::class, 'index'])
                ->middleware('throttle:public-api');

            Route::post('/', [PostController::class, 'store']);
            Route::put( '{post}', [PostController::class, 'update']);
            Route::delete('{post}', [PostController::class, 'destroy']);

            Route::post('{post}/comments', [CommentController::class, 'store']);
            Route::put('{post}/comments/{comment}', [CommentController::class, 'update']);
            Route::delete('{post}/comments/{comment}', [CommentController::class, 'destroy']);

        });

        Route::prefix('analytics')->group(function (): void {
            Route::get('posts', [AnalyticsController::class, 'posts']);
            Route::get('comments', [AnalyticsController::class, 'comments']);
            Route::get('users', [AnalyticsController::class, 'users']);
        });
    });
});
