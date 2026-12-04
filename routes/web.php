<?php

use App\Http\Controllers\Admin\PackageController as AdminPackageController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AutoreplyController;
use App\Http\Controllers\BroadcastController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\TemplateController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/packages', [DashboardController::class, 'packages'])->name('packages');
    Route::view('/tips', 'tips')->name('tips');
    Route::get('/templates', [TemplateController::class, 'index'])->name('templates');

    Route::get('/devices', [DeviceController::class, 'index'])->name('devices.index');
    Route::post('/devices', [DeviceController::class, 'store'])->name('devices.store');
    Route::get('/devices/{device}', [DeviceController::class, 'show'])->name('devices.show');
    Route::put('/devices/{device}', [DeviceController::class, 'update'])->name('devices.update');
    Route::delete('/devices/{device}', [DeviceController::class, 'destroy'])->name('devices.destroy');
    Route::get('/devices/{device}/status', [DeviceController::class, 'status'])->name('devices.status');
    Route::get('/devices/{device}/qr', [DeviceController::class, 'qr'])->name('devices.qr');
    Route::post('/devices/{device}/pair-code', [DeviceController::class, 'pairCode'])->name('devices.pair-code');
    Route::post('/devices/{device}/token', [DeviceController::class, 'regenerateToken'])->name('devices.token');
    Route::post('/devices/{device}/disconnect', [DeviceController::class, 'disconnect'])->name('devices.disconnect');
    Route::post('/devices/{device}/reconnect', [DeviceController::class, 'reconnect'])->name('devices.reconnect');
    Route::post('/devices/{device}/test', [DeviceController::class, 'testSend'])->name('devices.test');

    Route::get('/send', [MessageController::class, 'compose'])->name('messages.compose');
    Route::post('/send', [MessageController::class, 'send'])->name('messages.send');
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/export', [MessageController::class, 'export'])->name('messages.export');
    Route::post('/messages/{message}/cancel', [MessageController::class, 'cancel'])->name('messages.cancel');

    Route::get('/contacts', [ContactController::class, 'index'])->name('contacts.index');
    Route::post('/contacts', [ContactController::class, 'store'])->name('contacts.store');
    Route::post('/contacts/import', [ContactController::class, 'import'])->name('contacts.import');
    Route::delete('/contacts/group', [ContactController::class, 'destroyGroup'])->name('contacts.destroy-group');
    Route::put('/contacts/{contact}', [ContactController::class, 'update'])->name('contacts.update');
    Route::delete('/contacts/{contact}', [ContactController::class, 'destroy'])->name('contacts.destroy');

    Route::get('/broadcasts', [BroadcastController::class, 'index'])->name('broadcasts.index');
    Route::get('/broadcasts/create', [BroadcastController::class, 'create'])->name('broadcasts.create');
    Route::post('/broadcasts', [BroadcastController::class, 'store'])->name('broadcasts.store');
    Route::get('/broadcasts/{broadcast}', [BroadcastController::class, 'show'])->name('broadcasts.show');
    Route::post('/broadcasts/{broadcast}/cancel', [BroadcastController::class, 'cancel'])->name('broadcasts.cancel');

    Route::get('/autoreplies', [AutoreplyController::class, 'index'])->name('autoreplies.index');
    Route::post('/autoreplies', [AutoreplyController::class, 'store'])->name('autoreplies.store');
    Route::put('/autoreplies/{autoreply}', [AutoreplyController::class, 'update'])->name('autoreplies.update');
    Route::post('/autoreplies/{autoreply}/toggle', [AutoreplyController::class, 'toggle'])->name('autoreplies.toggle');
    Route::delete('/autoreplies/{autoreply}', [AutoreplyController::class, 'destroy'])->name('autoreplies.destroy');

    Route::middleware(EnsureAdmin::class)->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/package', [AdminUserController::class, 'assignPackage'])->name('users.package');
        Route::get('/packages', [AdminPackageController::class, 'index'])->name('packages.index');
        Route::post('/packages', [AdminPackageController::class, 'store'])->name('packages.store');
        Route::put('/packages/{package}', [AdminPackageController::class, 'update'])->name('packages.update');
        Route::delete('/packages/{package}', [AdminPackageController::class, 'destroy'])->name('packages.destroy');
        Route::get('/settings', [AdminSettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [AdminSettingController::class, 'update'])->name('settings.update');
        Route::put('/settings/watermark', [AdminSettingController::class, 'updateWatermark'])->name('settings.watermark');
        Route::post('/settings/logo', [AdminSettingController::class, 'updateLogo'])->name('settings.logo');
        Route::delete('/settings/logo', [AdminSettingController::class, 'destroyLogo'])->name('settings.logo.destroy');
    });
});
