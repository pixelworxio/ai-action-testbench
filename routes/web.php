<?php

use App\Livewire\SubscriptionDetail;
use App\Livewire\SubscriptionList;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::get('/subscriptions', SubscriptionList::class)
    ->middleware(['auth', 'verified'])
    ->name('subscriptions.index');

Route::get('/subscriptions/{subscription}', SubscriptionDetail::class)
    ->middleware(['auth', 'verified'])
    ->name('subscriptions.show');

require __DIR__.'/settings.php';
