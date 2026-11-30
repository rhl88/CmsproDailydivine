<?php

namespace App\Apps\CmsproDailydivine\Controllers\User;

use App\Apps\CmsproDailydivine\Controllers\Home\HomeController;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 用户中心 · 我的签运
 *
 * 用户中心入口与前台「我的签运」是同一份数据与同一套页面，
 * 这里直接复用 HomeController 的渲染逻辑，避免两套查询口径。
 */
class HistoryController extends Controller
{
    public function index(Request $request, HomeController $home)
    {
        return $home->history($request);
    }
}
