<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Auth\Events\Verified;
use App\Mail\VerifySimulatedMail;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SourceController;
use App\Http\Controllers\Api\NewsController;
use App\Http\Controllers\Api\VoteController;
use App\Http\Controllers\Api\PredictController;
use App\Http\Controllers\Api\NewsPredictController;
use App\Http\Controllers\Api\Admin\ScrapeLogController;
use App\Http\Controllers\Api\HealthController;

Route::prefix('/v1')->group(function () {
    // Salud pública
    Route::get('/health', [HealthController::class, 'index']);

    // Auth públicas
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login',    [AuthController::class, 'login']);

    // Protegidas (Sanctum stateful o token)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // Reenviar/verificar (simulación o envío real) vía API
        Route::post('/email/verification-notification', function (Request $request) {
            $user = $request->user();
            if (! $user) return response()->json(['message'=>'Unauthenticated'], 401);

            if (env('VERIFY_EMAIL_SIMULATE', false)) {
                if (is_null($user->email_verified_at)) {
                    $user->forceFill(['email_verified_at' => now()])->save();
                    event(new Verified($user));
                }
                try { Mail::to($user->email)->send(new VerifySimulatedMail($user)); } catch (\Throwable $e) {}
                return response()->json(['message'=>'Cuenta verificada (simulación)']);
            }

            $user->sendEmailVerificationNotification();
            return response()->json(['message'=>'Enlace de verificación enviado']);
        })->name('api.verification.send');

        // Fuentes
        Route::get('/sources',  [SourceController::class, 'index']);
        Route::post('/sources', [SourceController::class, 'store']);

        // Noticias
        Route::get('/news',        [NewsController::class, 'index']);
        Route::get('/news/{id}',   [NewsController::class, 'show']);
        Route::post('/news',       [NewsController::class, 'store']);

        // Votos
        Route::post('/news/{id}/vote', [VoteController::class, 'vote']);

        // Predicciones
        Route::post('/predict', [PredictController::class, 'predict']);
        Route::post('/news/{id}/predict', [NewsPredictController::class, 'predictForNews']);

        // Admin (token + rol)
        Route::middleware(['role:admin'])->group(function () {
            Route::get('/admin/scrape-log', [ScrapeLogController::class, 'index']);
        });
    });
});

