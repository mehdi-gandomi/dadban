<?php

use App\Http\Controllers\ContentController;
use App\Http\Controllers\DeskController;
use App\Http\Controllers\JoinTeamController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\SignupController;
use App\Http\Controllers\WidgetController;
use App\Http\Middleware\LegalAdmin;
use App\Models\LegalSetting;
use App\Services\SewingBotTemplate;
use Illuminate\Support\Facades\Route;

Route::view('/join', 'team-join');
Route::get('/join/login', function () {
    if (auth()->check()) {
        return redirect('/join');
    }

    redirect()->setIntendedUrl(url('/join'));

    return redirect('/admin/login');
});
Route::post('/join', JoinTeamController::class)->middleware('throttle:10,1');
Route::get('/', fn () => view('landing', ['bot' => LegalSetting::current()]));
Route::get('/sewing', fn () => view('sewing-landing', [
    'bot' => LegalSetting::where('name', SewingBotTemplate::NAME)->first(),
]));
Route::get('/widget/{bot}', [WidgetController::class, 'show']);
Route::get('/articles/{slug}', [ContentController::class, 'article']);
Route::get('/tutorials/{slug}', [ContentController::class, 'tutorial']);
Route::get('/knowledge-media/{source}/{file}', [MediaController::class, 'show'])->whereNumber('source');
Route::get('/embed/{bot}/widget.js', [WidgetController::class, 'script']);
Route::redirect('/login', '/admin/login')->name('login');
Route::get('/signup', [SignupController::class, 'show'])->name('signup');
Route::post('/signup', [SignupController::class, 'store'])->middleware('throttle:10,1')->name('signup.store');
Route::get('/pricing', [SignupController::class, 'pricing'])->name('pricing');
Route::get('/terms', fn () => view('saas-legal', ['title' => __('saas.terms'), 'body' => __('saas.terms_body')]))->name('terms');
Route::get('/privacy', fn () => view('saas-legal', ['title' => __('saas.privacy'), 'body' => __('saas.privacy_body')]))->name('privacy');
Route::get('/payment/test/{authority}', [PaymentController::class, 'test'])->name('payment.test');
Route::post('/payment/callback', [PaymentController::class, 'callback'])->name('payment.callback');
Route::prefix('admin')->middleware(['auth', LegalAdmin::class])->controller(DeskController::class)->group(function () {
    Route::get('workspace', 'index');
    Route::post('{bot}/socket', 'socket');
    Route::post('bots', 'create');
    Route::post('{bot}/settings', 'settings');
    Route::get('models/{provider}', 'models');
    Route::post('{bot}/sources/{source?}', 'save');
    Route::delete('{bot}/sources/{source}', 'remove');
    Route::post('desk/{chat}', 'reply');
    Route::post('desk/{chat}/triage', 'triage');
    Route::post('desk/{chat}/copilot', 'copilot');
    Route::get('canned', 'canned');
    Route::post('canned', 'canned');
    Route::post('presence', 'presence');
    Route::get('analytics', 'analytics');
    Route::post('{bot}/playground', 'playground');
    Route::get('{bot}/unanswered', 'unanswered');
    Route::post('{bot}/sources/{source}/rollback/{version}', 'rollback');

});
