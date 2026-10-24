<?php

use Illuminate\Support\Facades\Route;
use Avisaas\TwoFactor\Http\Controllers\Admin\TwoFactor as AdminTwoFactor;
use Avisaas\TwoFactor\Http\Controllers\TwoFactor;

$adminPrefix = config('igniter-admin.url', 'admin');


Route::group([
    'prefix'     => $adminPrefix . '/avisaas/twofactor',
    'middleware' => ['web', 'igniter:admin'],
], function () {
    
    Route::get('/', [AdminTwoFactor::class, 'index'])->name('avisaas.twofactor.challenge');
    
    Route::match(['GET', 'POST'], '/setup', [AdminTwoFactor::class, 'setup'])->name('avisaas.twofactor.setup');
    Route::post('/verify', [AdminTwoFactor::class, 'verify'])
        ->middleware('throttle:5,1')
        ->name('avisaas.twofactor.verify');
});


Route::group([
    'prefix'     => 'avisaas/twofactor',
    'middleware' => ['web'],
], function () {
    Route::get('/challenge', [TwoFactor::class, 'index'])->name('avisaas.twofactor.customer.challenge');
    Route::get('/setup', [TwoFactor::class, 'setup'])->name('avisaas.twofactor.customer.setup');
    Route::post('/verify', [TwoFactor::class, 'verify'])
        ->middleware('throttle:5,1')
        ->name('avisaas.twofactor.customer.verify');
});
