<?php

use App\Apps\CmsproDailydivine\Controllers\Home\AuthController;
use App\Apps\CmsproDailydivine\Controllers\Home\HomeController;
use Illuminate\Support\Facades\Route;

// 首页：八种玩法入口
Route::get('/', [HomeController::class, 'index'])->name('index');

// 起课页（按 method_key 渲染对应玩法）
Route::get('/method/{key}', [HomeController::class, 'method'])->name('method');

// 我的签运（免登录按访客标识，登录后按账号）
Route::get('/history', [HomeController::class, 'history'])->name('history');

// 我的：当前账号信息（未登录跳转登录页）
Route::get('/me', [HomeController::class, 'me'])->name('me');

// 应用独立登录 / 注册 / 修改密码页（登录复用框架 API，修改密码走本应用接口）
Route::get('/login', [AuthController::class, 'login'])->name('login');
Route::get('/register', [AuthController::class, 'register'])->name('register');
Route::get('/password', [AuthController::class, 'password'])->name('password');
