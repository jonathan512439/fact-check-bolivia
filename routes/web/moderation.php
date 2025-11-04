<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\ModerationController;
use App\Http\Controllers\Web\DashboardController;
use Illuminate\Support\Facades\Storage;

Route::middleware(['auth','verified','can:moderate'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/moderation', [ModerationController::class, 'index'])->name('mod.index');
    Route::get('/moderation/news/{id}', [ModerationController::class, 'show'])->name('mod.show');
    Route::post('/moderation/news/{id}/decide', [ModerationController::class, 'decide'])->name('mod.decide');
    Route::get('/dataset/latest', function () {
        $files = collect(Storage::files('exports'))
            ->filter(fn ($p) => str_ends_with($p, '.csv'))
            ->sort()
            ->values();

        abort_if($files->isEmpty(), 404, 'No hay exports disponibles');

        $last = $files->last();
        return response()->download(Storage::path($last));
    })->name('dataset.latest.download');

});
