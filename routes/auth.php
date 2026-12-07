<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('forgot-password', [ForgotPasswordController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [ForgotPasswordController::class, 'store'])
        ->name('password.email');

    Route::get('forgot-password/otp', [ForgotPasswordController::class, 'showOtp'])
        ->name('password.otp');

    Route::post('forgot-password/otp', [ForgotPasswordController::class, 'verifyOtp'])
        ->name('password.otp.verify');

    Route::post('forgot-password/otp/resend', [ForgotPasswordController::class, 'resendOtp'])
        ->name('password.otp.resend');

    Route::get('reset-password', [ForgotPasswordController::class, 'showResetForm'])
        ->name('password.reset');

    Route::post('reset-password', [ForgotPasswordController::class, 'resetPassword'])
        ->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
