<?php

use Illuminate\Support\Facades\Route;
use App\Apps\CmsproDailydivine\Controllers\HomeApi\AuthController;
use App\Apps\CmsproDailydivine\Controllers\HomeApi\DivineApiController;

// 注册（验证码发送与校验由统一登录应用提供）
Route::post('/auth/register/phone', [AuthController::class, 'registerByPhone'])->name('auth.register.phone');
Route::post('/auth/register/email', [AuthController::class, 'registerByEmail'])->name('auth.register.email');

// 修改密码（应用独立实现，仅当前登录账号可操作）
Route::put('/auth/password', [AuthController::class, 'changePassword'])->name('auth.password');

// 玩法列表（含各玩法今日剩余次数）
Route::get('/methods', [DivineApiController::class, 'methods'])->name('methods');

// 单玩法额度
Route::get('/quota/{key}', [DivineApiController::class, 'quota'])->name('quota');

// 执行起课（H5 与小程序通用核心接口）
Route::post('/draw', [DivineApiController::class, 'draw'])->name('draw');

// 按记录 ID 回看结果
Route::get('/result/{id}', [DivineApiController::class, 'result'])->name('result');

// 我的签运
Route::get('/history', [DivineApiController::class, 'history'])->name('history');
