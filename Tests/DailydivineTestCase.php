<?php

namespace App\Apps\CmsproDailydivine\Tests;

use App\Apps\CmsproDailydivine\Install;
use App\Apps\CmsproDailydivine\Models\Method;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 每日一签测试基类
 *
 * 1. RefreshDatabase 只跑框架迁移，应用表需手动执行 Migrations；
 * 2. 应用 ServiceProvider 仅对已安装应用注册，测试环境手动注册以加载路由、视图与 helpers；
 * 3. 内置内容通过 Install 导入，保证八种玩法都有可用的签文与卦库。
 */
abstract class DailydivineTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->runAppMigrations();
        $this->registerAppProvider();
        $this->seedBuiltinContent();
    }

    protected function runAppMigrations(): void
    {
        $files = glob(dirname(__DIR__) . '/Migrations/*.php') ?: [];
        sort($files);
        foreach ($files as $file) {
            $migration = require $file;
            if (is_object($migration) && method_exists($migration, 'up')) {
                $migration->up();
            }
        }
    }

    protected function registerAppProvider(): void
    {
        $provider = $this->app->register(\App\Apps\CmsproDailydivine\ServiceProvider::class);
        if ($provider && method_exists($provider, 'boot')) {
            $this->app->call([$provider, 'boot']);
        }
        $this->app->make('router')->getRoutes()->refreshNameLookups();
    }

    /**
     * 导入内置玩法与签文库（幂等，只在缺失时补）
     */
    protected function seedBuiltinContent(): void
    {
        (new Install)->install();
        cmspro_dailydivine_forget_config_cache();
    }

    protected function method(string $key = 'qian'): Method
    {
        return Method::where('method_key', $key)->firstOrFail();
    }
}
