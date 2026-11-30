<?php

use Illuminate\Support\Facades\Route;
use App\Apps\CmsproDailydivine\Controllers\Home\HomeController;

// 首页：八种玩法入口
Route::get('/', [HomeController::class, 'index'])->name('index');

// 起课页（按 method_key 渲染对应玩法）
Route::get('/method/{key}', [HomeController::class, 'method'])->name('method');

// 我的签运（免登录按访客标识，登录后按账号）
Route::get('/history', [HomeController::class, 'history'])->name('history');
