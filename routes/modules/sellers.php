<?php

use App\Http\Controllers\Admin\SellerVerificationController;
use App\Http\Controllers\Public\SellerProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Seller public profile and admin verification (SRS 15, 21, 23.2)
|--------------------------------------------------------------------------
| `/sellers/{seller}` takes `{id}` or `{id}-{slug}` and is guest accessible.
| The verification toggle is admin only. Loaded twice (root = Bangla, /en).
*/
Route::get('/sellers/{seller}', SellerProfileController::class)
    ->where('seller', '[0-9]+(?:-[^/]*)?')
    ->name('sellers.show');

Route::middleware(['auth', 'approved', 'role:admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::post('/users/{user}/verify', [SellerVerificationController::class, 'store'])->name('users.verify');
    Route::post('/users/{user}/unverify', [SellerVerificationController::class, 'destroy'])->name('users.unverify');
});
