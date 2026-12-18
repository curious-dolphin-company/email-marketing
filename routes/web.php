<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UnsubscribeController;
use App\Http\Controllers\SubscribeController;
use App\Http\Controllers\CampaignOpenController;
use Illuminate\Support\Facades\Route;
use App\Livewire\Campaigns\CampaignList;
use App\Livewire\Campaigns\CampaignForm;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return view('welcome');
});

Route::middleware('throttle:10,1')->group(function () {
    Route::get('/subscribe/{publicId}', [SubscribeController::class, 'show'])->name('subscribe.show');
    Route::post('/subscribe/{publicId}', [SubscribeController::class, 'store'])->name('subscribe.store');
});

Route::get('/tracking/campaign-open/{token}', [CampaignOpenController::class, 'pixel'])
    ->whereUuid('token')
    ->name('campaign.open');

/*
|--------------------------------------------------------------------------
| Auth-Protected Routes (require login + email verification)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    
    Route::get('/campaigns', function () {
        return view('campaigns.index');
    })->name('campaigns.index');

    Route::get('/campaigns/create', function () {
        return view('campaigns.create');
    })->name('campaigns.create');

    Route::get('/campaigns/{campaignId}/', function (int $campaignId) {
        return view('campaigns.edit', compact('campaignId'));
    })->name('campaigns.edit');


    Route::get('/subscribers', function () {
        return view('subscribers.index');
    })->name('subscribers.index');

    Route::get('/subscribers/create', function () {
        return view('subscribers.create');
    })->name('subscribers.create');

    Route::get('/subscribers/{subscriberId}/', function (int $subscriberId) {
        return view('subscribers.edit', compact('subscriberId'));
    })->name('subscribers.edit');

    Route::get('/assets', function () {
        return view('assets.index');
    })->name('assets.index');
});

/*
|--------------------------------------------------------------------------
| Auth-Protected Routes (require login only)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});


/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::middleware('throttle:60,1')->get('/unsubscribe/{token}', [UnsubscribeController::class, 'unsubscribe'])
    ->name('unsubscribe');


require __DIR__.'/auth.php';
