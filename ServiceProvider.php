<?php

namespace App\Apps\CmsproDailydivine;

use App\Apps\CmsproDailydivine\Http\Middleware\ForceJsonResponse;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

/**
 * 每日一签应用 · 服务提供者
 *
 * 注册三终端路由、视图命名空间与配置：
 * - 后台：/admin/cmspro/dailydivine（JSON 接口 /api/admin/cmspro/dailydivine）
 * - 用户端：/user/cmspro/dailydivine
 * - 前台：/cmspro/dailydivine（公开 API /api/cmspro/dailydivine）
 */
class ServiceProvider extends BaseServiceProvider
{
    private const APP_PATH = 'app/Apps/CmsproDailydivine';

    private const CONFIG_KEY = 'apps.cmspro.dailydivine';

    private const VIEW_NAMESPACE = 'cmspro.dailydivine';

    public function register(): void
    {
        $helpers = base_path(self::APP_PATH . '/helpers.php');
        if (file_exists($helpers)) {
            require_once $helpers;
        }

        $this->mergeConfigFrom(
            base_path(self::APP_PATH . '/Config/dailydivine.php'),
            self::CONFIG_KEY
        );
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
    }

    protected function registerRoutes(): void
    {
        // 后台管理端
        Route::prefix('admin/cmspro/dailydivine')
            ->middleware(['web', 'auth:admin', 'permission:admin'])
            ->name('cmspro.dailydivine.admin.')
            ->group(base_path(self::APP_PATH . '/Routes/admin.php'));

        // 后台 JSON 接口
        Route::prefix('api/admin/cmspro/dailydivine')
            ->middleware(['web', ForceJsonResponse::class, 'auth:admin'])
            ->name('cmspro.dailydivine.admin.api.')
            ->group(base_path(self::APP_PATH . '/Routes/admin-api.php'));

        // 用户中心端
        Route::prefix('user/cmspro/dailydivine')
            ->middleware(['web', 'auth:web'])
            ->name('cmspro.dailydivine.user.')
            ->group(base_path(self::APP_PATH . '/Routes/user.php'));

        // 前台 H5 页面
        Route::prefix('cmspro/dailydivine')
            ->middleware(['web'])
            ->name('cmspro.dailydivine.home.')
            ->group(base_path(self::APP_PATH . '/Routes/home.php'));

        // 前台公开 API（H5 与小程序通用）
        Route::prefix('api/cmspro/dailydivine')
            ->middleware(['web', ForceJsonResponse::class, 'throttle:120,1'])
            ->name('cmspro.dailydivine.api.')
            ->group(base_path(self::APP_PATH . '/Routes/home-api.php'));
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path(self::APP_PATH . '/Views'),
            self::VIEW_NAMESPACE
        );
    }
}
