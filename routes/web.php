<?php

use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PublicWebsiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicWebsiteController::class, 'index'])->name('website.index');
Route::get('/website/{content}', [PublicWebsiteController::class, 'show'])->name('website.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('content', ContentController::class);
    Route::post('/content/{content}/submit', [ContentController::class, 'submit'])->name('content.submit');

    Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
    Route::post('/approvals/{content}/approve', [ApprovalController::class, 'approve'])->name('approvals.approve');
    Route::post('/approvals/{content}/reject', [ApprovalController::class, 'reject'])->name('approvals.reject');

    Route::get('/audit-trail', [AuditLogController::class, 'index'])->name('audit.index');
});
