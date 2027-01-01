<?php

use App\Http\Controllers\ChannelController;
use App\Http\Controllers\StoreSessionController;
use App\Http\Controllers\VoiceController;
use App\Http\Controllers\WidgetController;
use App\Http\Controllers\WhatsAppQrController;
use Illuminate\Support\Facades\Route;

Route::prefix('stores/{bot}')->controller(StoreSessionController::class)->group(function () {
    Route::post('ticket', 'ticket')->middleware('throttle:120,1');
    Route::post('login', 'login')->middleware('throttle:15,1');
    Route::post('orders', 'orders')->middleware('throttle:30,1');
    Route::post('logout', 'logout')->middleware('throttle:30,1');
});

Route::prefix('widget/{bot}')->controller(WidgetController::class)->group(function () {
    Route::get('/', 'history')->middleware('throttle:150,1');
    Route::post('/', 'send')->middleware('throttle:20,1');
    Route::post('/voice', 'voice')->middleware('throttle:10,1');
    Route::post('/socket', 'socket')->middleware('throttle:20,1');
    Route::post('/feedback', 'feedback')->middleware('throttle:30,1');
    Route::post('/csat', 'csat')->middleware('throttle:30,1');
});

Route::match(['get', 'post'], 'channels/{channel}/{bot}/{secret?}/{action?}', [ChannelController::class, 'webhook'])->middleware('throttle:120,1');

// Callbacks from the separate Go WhatsApp core (site_url = {app}/api).
Route::get('whatsapp/link/{type}', [WhatsAppQrController::class, 'link'])->middleware('throttle:60,1');
Route::post('whatsapp/received', [WhatsAppQrController::class, 'received'])->middleware('throttle:120,1');
Route::get('whatsapp/messages', [WhatsAppQrController::class, 'messages'])->middleware('throttle:120,1');
Route::get('whatsapp/sent', [WhatsAppQrController::class, 'sent'])->middleware('throttle:120,1');

Route::post('voice/{bot}/answer', [VoiceController::class, 'answer'])->middleware('throttle:60,1');
Route::post('voice/{bot}/handoff', [VoiceController::class, 'handoff'])->middleware('throttle:60,1');
