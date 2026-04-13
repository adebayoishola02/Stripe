<?php

use App\Http\Controllers\StripeAccountController;
use App\Http\Controllers\StripeCardController;
use App\Http\Controllers\StripeCustomerProfileController;
use App\Http\Controllers\StripePaymentController;
use Illuminate\Support\Facades\Route;

//import auth controller
use App\Http\Middleware\AuthenticateWithAuthServer;

/*
****************************************************
AUTH MIDDLEWARE
****************************************************
*/

Route::prefix('/v1')->group(function () {
    Route::middleware(AuthenticateWithAuthServer::class)->group(function () {

        // User Details
        Route::get('/user/details', ['App\Http\Controllers\UserController', 'index']);

        // Account
        Route::get('/accounts', [StripeAccountController::class, 'index']);
        Route::put('/account', [StripeAccountController::class, 'store']);
        Route::patch('/account/{uuid}', [StripeAccountController::class, 'update'])->whereUuid('uuid');
        Route::get('/account/{uuid}', [StripeAccountController::class, 'show'])->whereUuid('uuid');
        Route::delete('/account/{uuid}', [StripeAccountController::class, 'destroy'])->whereUuid('uuid');

        // Customer Profile
        Route::get('/customers', [StripeCustomerProfileController::class, 'index']);
        Route::put('/customer', [StripeCustomerProfileController::class, 'store']);
        Route::patch('/customer/{uuid}', [StripeCustomerProfileController::class, 'update'])->whereUuid('uuid');
        Route::get('/customer/{uuid}', [StripeCustomerProfileController::class, 'show'])->whereUuid('uuid');
        Route::delete('/customer/{uuid}', [StripeCustomerProfileController::class, 'destroy'])->whereUuid('uuid');

        // Card On File
        Route::get('/cards', [StripeCardController::class, 'index']);
        Route::put('/card', [StripeCardController::class, 'store']);
        Route::get('/card/{uuid}', [StripeCardController::class, 'show'])->whereUuid('uuid');
        Route::delete('/card/{uuid}', [StripeCardController::class, 'destroy'])->whereUuid('uuid');
        Route::patch('/card/{uuid}', [StripeCardController::class, 'set_as_default'])->whereUuid('uuid');
        Route::put('/create/{uuid}', [StripeCardController::class, 'createIntent'])->whereUuid('uuid');

        // Payments
        Route::get('/payments', [StripePaymentController::class, 'index']);
        Route::put('/payments', [StripePaymentController::class, 'process']);

        Route::prefix('/admin')
            ->middleware(\App\Http\Middleware\CheckAdminUser::class)
            ->group(function () {});
    });
});
