<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\AuthController as WebAuth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Mail;
use App\Mail\VerifySimulatedMail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;

Route::get('/login',    [WebAuth::class, 'showLogin'])->name('login');
Route::post('/login',   [WebAuth::class, 'login'])->middleware('throttle:login','honeypot');
Route::get('/register', [WebAuth::class, 'showRegister'])->name('register');
Route::post('/register',[WebAuth::class, 'register'])->middleware('throttle:register','honeypot');
Route::post('/logout',  [WebAuth::class, 'logout'])->name('logout');

// Password reset (flujo clásico)
Route::get('/forgot-password', function () {
    return view('auth.forgot-password');
})->middleware('guest')->name('password.request');

Route::post('/forgot-password', function (Request $request) {
    $request->validate(['email' => ['required','email']]);
    $status = Password::sendResetLink($request->only('email'));
    return $status === Password::RESET_LINK_SENT
        ? back()->with('ok', __($status))
        : back()->withErrors(['email' => __($status)]);
})->middleware(['guest','throttle:login','honeypot'])->name('password.email');

Route::get('/reset-password/{token}', function (string $token) {
    return view('auth.reset-password', ['token' => $token, 'email' => request('email')]);
})->middleware('guest')->name('password.reset');

Route::post('/reset-password', function (Request $request) {
    $request->validate([
        'token'    => ['required'],
        'email'    => ['required','email'],
        'password' => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::min(8)],
    ]);

    $status = Password::reset(
        $request->only('email','password','password_confirmation','token'),
        function ($user, $password) {
            $user->forceFill([
                'password' => \Illuminate\Support\Facades\Hash::make($password),
                'remember_token' => \Illuminate\Support\Str::random(60),
            ])->save();
        }
    );

    return $status === Password::PASSWORD_RESET
        ? redirect()->route('login')->with('ok', __($status))
        : back()->withErrors(['email' => [__($status)]]);
})->middleware('guest')->name('password.update');

// Verificación de email
Route::get('/email/verify', function () {
    return view('auth.verify-email');
})->middleware('auth')->name('verification.notice');

Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
    $request->fulfill();
    return redirect()->route('home')->with('ok','Email verificado.');
})->middleware(['auth','signed'])->name('verification.verify');

Route::post('/email/verification-notification', function (Request $request) {
    $user = $request->user();
    if (!$user) return redirect()->route('login');

    // Modo simulación: marca verificado inmediatamente y, de forma best-effort, envía correo de cortesía
    if (env('VERIFY_EMAIL_SIMULATE', false)) {
        if (is_null($user->email_verified_at)) {
            $user->forceFill(['email_verified_at' => now()])->save();
            event(new \Illuminate\Auth\Events\Verified($user));
        }
        try {
            Mail::to($user->email)->send(new VerifySimulatedMail($user));
        } catch (\Throwable $e) {
            // Ignora errores de envío en simulación
        }
        return back()->with('ok','Cuenta verificada automáticamente (simulación).');
    }

    // Flujo estándar de Laravel (notificación por defecto)
    $user->sendEmailVerificationNotification();
    return back()->with('ok','Enlace de verificación enviado.');
})->middleware(['auth','throttle:6,1'])->name('verification.send');

// Ruta de verificación simulada (botón del email)
Route::get('/email/verify/sim', function (Request $request) {
    if (! $request->hasValidSignature()) abort(403);
    $id = (int) $request->query('id');
    $user = \App\Models\User::find($id);
    abort_unless($user, 404);
    if (is_null($user->email_verified_at)) {
        $user->forceFill(['email_verified_at' => now()])->save();
        event(new \Illuminate\Auth\Events\Verified($user));
    }
    return redirect()->route('home')->with('ok','Email verificado.');
})->name('verification.sim');

// Dev-only helpers to simulate verification locally
if (app()->environment('local')) {
    Route::get('/dev/verification-link', function (Request $request) {
        $user = $request->user();
        abort_unless($user, 401);
        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(config('auth.verification.expire', 60)),
            ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())]
        );
        return response()->json(['link' => $url]);
    })->middleware('auth')->name('dev.verification-link');

    Route::post('/dev/verify-me', function (Request $request) {
        $user = $request->user();
        abort_unless($user, 401);
        if (!$user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }
        return back()->with('ok','Cuenta marcada como verificada (entorno local).');
    })->middleware('auth')->name('dev.verify-me');
}
