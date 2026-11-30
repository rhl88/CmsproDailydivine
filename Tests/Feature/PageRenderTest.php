<?php

namespace App\Apps\CmsproDailydivine\Tests\Feature;

use App\Apps\CmsproDailydivine\Models\Method;
use App\Apps\CmsproDailydivine\Models\Text;
use App\Apps\CmsproDailydivine\Tests\DailydivineTestCase;
use App\Enums\Status;
use App\Models\AdminRole;
use App\Models\AdminUser;

/**
 * 页面渲染冒烟：三端视图可正常出页面（Blade 语法、局部视图、命名空间）
 */
class PageRenderTest extends DailydivineTestCase
{
    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $role = AdminRole::firstOrCreate(
            ['code' => 'super_admin'],
            [
                'name' => '超级管理员',
                'description' => '系统内置超级管理员',
                'parent_id' => 0,
                'sort' => 0,
                'status' => Status::ENABLED,
            ]
        );

        $this->admin = AdminUser::create([
            'username' => 'render_' . uniqid(),
            'password' => bcrypt('password'),
            'name' => '渲染测试',
            'status' => 1,
        ]);
        $this->admin->roles()->attach($role->id);
    }

    public function test_后台页面全部可渲染(): void
    {
        $method = $this->method('qian');
        $text = Text::where('method_key', 'qian')->firstOrFail();

        $pages = [
            '/admin/cmspro/dailydivine/methods',
            '/admin/cmspro/dailydivine/methods/form',
            '/admin/cmspro/dailydivine/methods/' . $method->id . '/edit',
            '/admin/cmspro/dailydivine/texts',
            '/admin/cmspro/dailydivine/texts/form?method_key=qian',
            '/admin/cmspro/dailydivine/texts/' . $text->id . '/edit',
            '/admin/cmspro/dailydivine/records',
            '/admin/cmspro/dailydivine/stats',
            '/admin/cmspro/dailydivine/settings',
        ];

        foreach ($pages as $page) {
            $this->actingAs($this->admin, 'admin')
                ->get($page)
                ->assertOk();
        }

        $this->actingAs($this->admin, 'admin')
            ->get('/admin/cmspro/dailydivine/settings')
            ->assertOk()
            ->assertSee('色调风格')
            ->assertSee('dd-tone-grid')
            ->assertSee('宣纸');
    }

    public function test_前台页面全部可渲染(): void
    {
        $this->get('/cmspro/dailydivine')
            ->assertOk()
            ->assertSee('data-theme="ink"', false)
            ->assertSee('dd-bottomnav')
            ->assertSee('首页')
            ->assertSee('我的');

        $this->get('/cmspro/dailydivine/method/qian')->assertOk();
        $this->get('/cmspro/dailydivine/history')->assertOk();
    }

    public function test_用户中心页面可渲染(): void
    {
        $this->get('/user/cmspro/dailydivine/history')->assertStatus(302);
    }
}
