<?php

use App\Http\Controllers\ChannelController;
use App\Http\Controllers\WidgetController;
use Illuminate\Support\Facades\Route;

Route::prefix('widget/{bot}')->controller(WidgetController::class)->group(function () {
    Route::get('/', 'history')->middleware('throttle:150,1');
    Route::post('/', 'send')->middleware('throttle:20,1');
    Route::post('/socket', 'socket')->middleware('throttle:20,1');
    Route::post('/feedback', 'feedback')->middleware('throttle:30,1');
});

Route::post('channels/{channel}/{bot}', [ChannelController::class, 'webhook'])->middleware('throttle:120,1');
