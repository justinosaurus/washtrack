<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderHistoryController;
use App\Http\Controllers\PickupPaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{order}/claim-stub', [OrderController::class, 'claimStub'])->name('orders.claim-stub');
    Route::post('/orders/{order}/reprint-claim-stub', [OrderController::class, 'reprintClaimStub'])->name('orders.reprint-claim-stub');
    Route::get('/orders/{order}/sticker', [OrderController::class, 'sticker'])->name('orders.sticker');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');

    Route::get('/queue', [QueueController::class, 'index'])->name('queue.index');
    Route::post('/queue/{queue}/start', [QueueController::class, 'start'])->name('queue.start');
    Route::post('/queue/{queue}/finish', [QueueController::class, 'finish'])->name('queue.finish');

    Route::get('/ready-for-pickup', [PickupPaymentController::class, 'index'])->name('pickup.index');
    Route::get('/orders/{order}/payment-release', [PickupPaymentController::class, 'showPaymentRelease'])->name('orders.payment-release');
    Route::post('/orders/{order}/pay', [PickupPaymentController::class, 'recordPayment'])->name('orders.pay');
    Route::post('/orders/{order}/release', [PickupPaymentController::class, 'release'])->name('orders.release');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/order-history', [OrderHistoryController::class, 'index'])->name('history.index');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::middleware('role:administrator')->group(function (): void {
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::patch('/categories/{category}/toggle-status', [CategoryController::class, 'toggleStatus'])->name('categories.toggle-status');
        Route::put('/settings/express-pricing', [CategoryController::class, 'updateExpressPricing'])->name('settings.express-pricing.update');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::patch('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
    });
});
