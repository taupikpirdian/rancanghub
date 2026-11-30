<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\InfraServerController;
use App\Http\Controllers\InfraSourceController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::inertia('/', 'Dashboard/Index')->name('home');
    Route::inertia('/about', 'About')->name('about');
    Route::controller(ClientController::class)->prefix('clients')->name('clients.')->group(function (): void {
        Route::get('/', 'index')->middleware('permission:view clients')->name('index');
        Route::post('/', 'store')->middleware('permission:create clients')->name('store');
        Route::put('/{client}', 'update')->middleware('permission:update clients')->name('update');
        Route::patch('/{client}/status', 'updateStatus')->middleware('permission:update clients')->name('status');
        Route::delete('/{client}', 'destroy')->middleware('permission:delete clients')->name('destroy');
    });
    Route::controller(InfraSourceController::class)->prefix('infra/sources')->name('infra.sources.')->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{infraSource}', 'update')->name('update');
        Route::patch('/{infraSource}/status', 'updateStatus')->name('status');
        Route::delete('/{infraSource}', 'destroy')->name('destroy');
    });
    Route::controller(InfraServerController::class)->prefix('infra/servers')->name('infra.servers.')->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{infraServer}', 'update')->name('update');
        Route::patch('/{infraServer}/status', 'updateStatus')->name('status');
        Route::delete('/{infraServer}', 'destroy')->name('destroy');
    });
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::middleware('role:superadmin')->group(function (): void {
        Route::resource('permissions', PermissionController::class)
            ->only(['index', 'store', 'update', 'destroy']);
        Route::resource('roles', RoleController::class)
            ->only(['index', 'store', 'update', 'destroy']);
        Route::resource('users', UserController::class)
            ->only(['index', 'store', 'update', 'destroy']);
        Route::patch('/users/{user}/status', [UserController::class, 'updateStatus'])
            ->name('users.status');
    });
});
