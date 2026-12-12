<?php

use App\Http\Controllers\SiteController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->group(function () {
    Route::get('session', fn (Request $request) => [
        'user' => $request->user()?->only('id', 'name'),
        'token' => csrf_token(),
    ])->middleware('throttle:120,1');

    Route::post('login', function (Request $request) {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($credentials)) {
            return response()->json(['message' => 'Неверная почта или пароль.'], 401);
        }
        $request->session()->regenerate();

        return ['user' => $request->user()->only('id', 'name'), 'token' => csrf_token()];
    })->middleware('throttle:6,1');

    Route::middleware('auth')->group(function () {
        Route::post('logout', function (Request $request) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return ['user' => null, 'token' => csrf_token()];
        });
        Route::get('team', fn () => User::orderBy('name')->get(['id', 'name']));
        Route::apiResource('sites', SiteController::class)->except('destroy');
    });
});
