<?php

use App\Http\Controllers\SubscriptionController;
use App\Livewire\SubscriptionDetail;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::get('/subscriptions', [SubscriptionController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('subscriptions.index');

Route::get('/subscriptions/{subscription}', SubscriptionDetail::class)
    ->middleware(['auth', 'verified'])
    ->name('subscriptions.show');

require __DIR__.'/settings.php';
