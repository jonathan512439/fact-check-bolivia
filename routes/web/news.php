<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\NewsController as WebNews;
use App\Http\Controllers\Web\DashboardController;

// Home y listados
Route::get('/', [WebNews::class, 'index'])->name('home');
Route::get('/news',      [WebNews::class, 'index'])->name('news.index');
Route::get('/news/{id}', [WebNews::class, 'show'])->name('news.show');

// Acciones con login
Route::middleware('auth','verified')->group(function () {
    Route::post('/news/{id}/vote',    [WebNews::class, 'vote'])->name('news.vote')->middleware('throttle:vote','honeypot');
    Route::post('/news/{id}/predict', [WebNews::class, 'predict'])->name('news.predict')->middleware('throttle:predict');
    Route::post('/news/{id}/hydrate-body', [WebNews::class, 'hydrateBody'])->name('news.hydrate')->middleware('can:moderate');

    // health
    Route::get('/health', [DashboardController::class, 'health'])->name('health');
});

