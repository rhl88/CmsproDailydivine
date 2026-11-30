<?php

use Illuminate\Support\Facades\Route;
use App\Apps\CmsproDailydivine\Controllers\Admin\MethodController;
use App\Apps\CmsproDailydivine\Controllers\Admin\TextController;
use App\Apps\CmsproDailydivine\Controllers\Admin\RecordController;
use App\Apps\CmsproDailydivine\Controllers\Admin\StatController;
use App\Apps\CmsproDailydivine\Controllers\Admin\SettingController;

// 设置
Route::get('/settings', [SettingController::class, 'getSettings'])->name('settings.get');
Route::post('/settings/save', [SettingController::class, 'update'])->name('settings.save');

// 玩法
Route::get('/methods', [MethodController::class, 'apiIndex'])->name('methods.list');
Route::get('/methods/{id}', [MethodController::class, 'show'])->name('methods.show');
Route::post('/methods', [MethodController::class, 'store'])->name('methods.store');
Route::put('/methods/{id}', [MethodController::class, 'update'])->name('methods.update');
Route::delete('/methods/{id}', [MethodController::class, 'destroy'])->name('methods.destroy');
Route::post('/methods/{id}/status', [MethodController::class, 'updateStatus'])->name('methods.status');

// 签文库
Route::get('/texts', [TextController::class, 'apiIndex'])->name('texts.list');
Route::get('/texts/{id}', [TextController::class, 'show'])->name('texts.show');
Route::post('/texts', [TextController::class, 'store'])->name('texts.store');
Route::put('/texts/{id}', [TextController::class, 'update'])->name('texts.update');
Route::delete('/texts/{id}', [TextController::class, 'destroy'])->name('texts.destroy');
Route::post('/texts/{id}/status', [TextController::class, 'updateStatus'])->name('texts.status');

// 记录
Route::get('/records', [RecordController::class, 'apiIndex'])->name('records.list');

// 统计
Route::get('/stats', [StatController::class, 'apiIndex'])->name('stats.list');
