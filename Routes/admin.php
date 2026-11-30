<?php

use Illuminate\Support\Facades\Route;
use App\Apps\CmsproDailydivine\Controllers\Admin\MethodController;
use App\Apps\CmsproDailydivine\Controllers\Admin\TextController;
use App\Apps\CmsproDailydivine\Controllers\Admin\RecordController;
use App\Apps\CmsproDailydivine\Controllers\Admin\StatController;
use App\Apps\CmsproDailydivine\Controllers\Admin\SettingController;

// 应用设置
Route::get('/settings', [SettingController::class, 'index'])->name('settings');

// 玩法管理
Route::get('/methods', [MethodController::class, 'index'])->name('methods');
Route::get('/methods/form', [MethodController::class, 'form'])->name('methods.form');
Route::get('/methods/{id}/edit', [MethodController::class, 'edit'])->name('methods.edit');

// 签文库
Route::get('/texts', [TextController::class, 'index'])->name('texts');
Route::get('/texts/form', [TextController::class, 'form'])->name('texts.form');
Route::get('/texts/{id}/edit', [TextController::class, 'edit'])->name('texts.edit');

// 抽签记录
Route::get('/records', [RecordController::class, 'index'])->name('records');

// 每日统计
Route::get('/stats', [StatController::class, 'index'])->name('stats');
