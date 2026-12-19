<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\MovieController;
//use App\Http\Controllers\Api\V1\WatchHistoryController;
use App\Http\Controllers\Api\V1\HomeController;
use App\Http\Controllers\Api\V1\GenreController;
use App\Http\Controllers\Api\V1\DirectorController;
use App\Http\Controllers\Api\V1\ActorController;
use App\Http\Controllers\Api\V1\RatingController;
use App\Http\Controllers\Api\V1\CommentController;
use App\Http\Controllers\Api\V1\WatchHistoryController;
use App\Http\Controllers\Api\V1\WatchlistController;
use App\Http\Controllers\Api\V1\PlaybackController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\SliderController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\Admin\AdminMovieController;

Route::prefix('v1')->group(function () {

    // Public routes
    Route::post('/login', [AuthApiController::class, 'login'])->middleware('throttle:login');
    Route::post('/register', [AuthApiController::class, 'register']);

    Route::get('/movies', [MovieController::class, 'index']);
    Route::get('/movies/{slug}', [MovieController::class, 'show']);

    Route::get('/home', [HomeController::class, 'index']);
    Route::get('/genres', [GenreController::class, 'index']);
    Route::get('/genres/{slug}/movies', [GenreController::class, 'movies']);
    Route::get('/directors', [DirectorController::class, 'index']);

    Route::get('/directors/{id}', [DirectorController::class, 'show'])->whereNumber('id');
    Route::get('/directors/{id}/movies', [DirectorController::class, 'movies'])->whereNumber('id');


    Route::get('/actors', [ActorController::class, 'index']);
    Route::get('/actors/{id}', [ActorController::class, 'show'])->whereNumber('id');
    Route::get('/actors/{id}/movies', [ActorController::class, 'movies'])->whereNumber('id');


    Route::get('/movies/{movieId}/ratings', [RatingController::class, 'index'])->whereNumber('movieId');

    Route::get('/movies/{movieId}/comments', [CommentController::class, 'index'])->whereNumber('movieId');


    // Authenticated routes
    Route::middleware('auth:sanctum')->group(function () {


        Route::post('/logout', [AuthApiController::class, 'logout']);
        Route::get('/me', [AuthApiController::class, 'me']);


        Route::post('/movies/{movieId}/ratings', [RatingController::class, 'store'])->whereNumber('movieId');
        Route::delete('/movies/{movieId}/ratings', [RatingController::class, 'destroy'])->whereNumber('movieId');


        Route::post('/movies/{movieId}/comments', [CommentController::class, 'store'])->whereNumber('movieId');
        Route::delete('/comments/{commentId}', [CommentController::class, 'destroy'])->whereNumber('commentId');


        Route::get('/me/watch-history', [WatchHistoryController::class, 'index']);
        Route::post('/movies/{movieId}/progress', [WatchHistoryController::class, 'update'])->whereNumber('movieId');
        Route::delete('/me/watch-history/{movieId}', [WatchHistoryController::class, 'destroy'])->whereNumber('movieId');


        Route::get('/me/watchlist', [WatchlistController::class, 'index']);
        Route::post('/me/watchlist/{movieId}', [WatchlistController::class, 'store'])->whereNumber('movieId');
        Route::delete('/me/watchlist/{movieId}', [WatchlistController::class, 'destroy'])->whereNumber('movieId');


        Route::get('/movies/{movieId}/watch', [PlaybackController::class, 'show'])->whereNumber('movieId');


        Route::post('/movies/{movieId}/reports', [ReportController::class, 'storeMovieReport'])->whereNumber('movieId');
        Route::post('/comments/{commentId}/reports', [ReportController::class, 'storeCommentReport'])->whereNumber('commentId');


        Route::get('/sliders', [SliderController::class, 'index']);


        Route::post('/profile', [ProfileController::class, 'update']);


        Route::prefix('admin')->middleware('admin')->group(function () {
                Route::apiResource('movies', AdminMovieController::class)->except(['update']);
                Route::post('/movies/{movie}', [AdminMovieController::class, 'update'])->whereNumber('movie');
            });
    });
});

// 10|L6g22mJEbh6KXgj6I8V8YEPwY4muC85pVRrGUFVc9187cb5f
