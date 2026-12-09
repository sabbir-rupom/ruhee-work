<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\MailerController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::prefix('mailer')->name('mailer.')->group(function (): void {
    Route::get('/', [MailerController::class, 'index'])->name('index');
    Route::post('/send', [MailerController::class, 'send'])
        ->middleware('throttle:20,1')
        ->name('send');
});
