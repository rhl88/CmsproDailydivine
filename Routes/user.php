<?php

use Illuminate\Support\Facades\Route;
use App\Apps\CmsproDailydivine\Controllers\User\HistoryController;

// 我的签运（按 user_id 隔离）
Route::get('/history', [HistoryController::class, 'index'])->name('history');
