<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\JoinController;
use App\Http\Controllers\SnowballController;
use App\Http\Controllers\TreeController;
use App\Http\Middleware\EnsureYolkaAdmin;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/tree');

Route::get('/tree', [TreeController::class, 'show'])->name('tree');
Route::get('/tree/feed', [TreeController::class, 'feed'])->name('tree.feed');
Route::get('/tree/state', [TreeController::class, 'state'])->name('tree.state');

Route::get('/join', [JoinController::class, 'form'])->name('join');
Route::post('/join', [JoinController::class, 'store'])->name('join.store');
Route::post('/snowball', [SnowballController::class, 'store'])->name('snowball');

Route::get('/admin/login', [AdminController::class, 'loginForm'])->name('admin.login');
Route::post('/admin/login', [AdminController::class, 'login'])->middleware('throttle:10,1')->name('admin.login.submit');

Route::middleware(EnsureYolkaAdmin::class)->group(function (): void {
    Route::get('/admin', [AdminController::class, 'index'])->name('admin');
    Route::post('/admin/logout', [AdminController::class, 'logout'])->name('admin.logout');
    Route::post('/admin/photos/{photo}/approve', [AdminController::class, 'approve'])->name('admin.approve');
    Route::post('/admin/photos/{photo}/reject', [AdminController::class, 'reject'])->name('admin.reject');
    Route::post('/admin/photos/{photo}/size', [AdminController::class, 'resize'])->name('admin.resize');
    Route::post('/admin/clear', [AdminController::class, 'clear'])->name('admin.clear');
});
