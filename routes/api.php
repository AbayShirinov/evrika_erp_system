<?php

use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\TestController;
use App\Http\Controllers\Api\WebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/orders', [OrderController::class, 'store']);
Route::get('/orders/{order}', [OrderController::class, 'show']);
Route::post('/orders/{order}/pay', [PaymentController::class, 'pay']);
Route::post('/webhook/acquiring', [WebhookController::class, 'acquiring']);
Route::post('/test/webhook/sign', [TestController::class, 'signWebhook']);
