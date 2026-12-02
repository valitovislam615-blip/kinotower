<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CountryController;
use App\Http\Controllers\Api\V1\FilmController;
use App\Http\Controllers\Api\V1\GenderController;
use App\Http\Controllers\Api\V1\RatingController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // ---------- Открытые ----------
    Route::get('/films', [FilmController::class, 'index']);
    Route::get('/films/{id}', [FilmController::class, 'show']);
    Route::get('/films/{id}/reviews', [ReviewController::class, 'filmReviews']);

    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/countries', [CountryController::class, 'index']);
    Route::get('/genders', [GenderController::class, 'index']);

    Route::post('/auth/signup', [AuthController::class, 'signup']);
    Route::post('/auth/signin', [AuthController::class, 'signin']);

    // ---------- Закрытые (Bearer-токен) ----------
    Route::middleware('auth:sanctum')->group(function () {

        Route::post('/auth/signout', [AuthController::class, 'signout']);

        Route::put('/users', [UserController::class, 'update']);
        Route::delete('/users', [UserController::class, 'destroy']);
        Route::get('/users/{id}', [UserController::class, 'show']);

        Route::get('/users/{userId}/reviews', [ReviewController::class, 'index']);
        Route::post('/users/{userId}/reviews', [ReviewController::class, 'store']);
        Route::delete('/users/{userId}/reviews/{id}', [ReviewController::class, 'destroy']);

        Route::get('/users/{userId}/ratings', [RatingController::class, 'index']);
        Route::post('/users/{userId}/ratings', [RatingController::class, 'store']);
        Route::delete('/users/{userId}/ratings/{id}', [RatingController::class, 'destroy']);
    });
});