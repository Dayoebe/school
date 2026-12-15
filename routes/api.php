<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FlutterwaveWebhookController;
use App\Http\Controllers\PaystackWebhookController;


/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::post('/payments/paystack/webhook', PaystackWebhookController::class)
    ->name('api.fee-payments.paystack.webhook');
Route::post('/payments/flutterwave/webhook', FlutterwaveWebhookController::class)
    ->name('api.fee-payments.flutterwave.webhook');
