<?php

namespace App\Apps\CmsproDailydivine\Tests\Feature;

use App\Apps\CmsproDailydivine\Models\Method;
use App\Apps\CmsproDailydivine\Models\Text;
use App\Apps\CmsproDailydivine\Tests\DailydivineTestCase;
use App\Enums\AppStatus;
use App\Enums\Status;
use App\Models\AdminRole;
use App\Models\AdminUser;
use App\Models\AppModel;
use App\Models\ConfigItem;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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
            ->assertSee('宣纸')
            ->assertSee('自定义')
            ->assertSee('dd-custom-ink')
            ->assertSee('未安装积分应用')
            ->assertSee('依赖应用')
            ->assertSee('统一登录')
            ->assertSee('手机验证码服务')
            ->assertSee('邮箱验证码服务');
    }

    public function test_积分类型下拉读取积分应用类型(): void
    {
        Schema::create('app_points_types', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 30);
            $table->string('code', 20)->unique();
            $table->string('unit', 10);
            $table->integer('sort')->default(0);
            $table->unsignedTinyInteger('status')->default(1);
            $table->timestamp('create_time')->nullable();
            $table->timestamp('update_time')->nullable();
        });

        DB::table('app_points_types')->insert([
            ['id' => 1, 'name' => '基础积分', 'code' => 'base', 'unit' => '分', 'sort' => 0, 'status' => 1],
            ['id' => 2, 'name' => '活动积分', 'code' => 'event', 'unit' => '分', 'sort' => 1, 'status' => 0],
        ]);

        AppModel::create([
            'app_id' => 'points',
            'name' => '积分',
            'version' => '1.0.0',
            'path' => 'app/Apps/Points',
            'status' => AppStatus::ENABLED,
        ]);

        $this->actingAs($this->admin, 'admin')
            ->get('/admin/cmspro/dailydivine/settings')
            ->assertOk()
            ->assertSee('基础积分')
            ->assertSee('活动积分')
            ->assertSee('已停用')
            ->assertDontSee('未安装积分应用');
    }

    public function test_前台页面全部可渲染(): void
    {
        $this->get('/cmspro/dailydivine')
            ->assertOk()
            ->assertSee('data-theme="ink"', false)
            ->assertSee('dd-bottomnav')
            ->assertSee('首页')
            ->assertSee('记录')
            ->assertSee('我的');

        $this->get('/cmspro/dailydivine/method/qian')->assertOk();
        $this->get('/cmspro/dailydivine/history')->assertOk();
    }

    public function test_登录注册页可渲染且我的未登录跳转登录页(): void
    {
        $this->get('/cmspro/dailydivine/login')
            ->assertOk()
            ->assertSee('dd-login-form', false)
            ->assertDontSee('dd-bottomnav')
            ->assertSee('用户名 / 邮箱 / 手机号');

        $this->get('/cmspro/dailydivine/register')
            ->assertOk()
            ->assertSee('dd-phone-register-form', false)
            ->assertSee('dd-email-register-form', false)
            ->assertSee('手机注册')
            ->assertSee('邮箱注册')
            ->assertDontSee('dd-bottomnav');

        $this->get('/cmspro/dailydivine/me')
            ->assertRedirect('/cmspro/dailydivine/login?redirect=' . urlencode('/cmspro/dailydivine/me'));

        $this->get('/cmspro/dailydivine/password')
            ->assertRedirect('/cmspro/dailydivine/login?redirect=' . urlencode('/cmspro/dailydivine/password'));
    }

    public function test_应用登录页依赖的框架登录接口可用(): void
    {
        $user = User::create([
            'username' => 'login_' . uniqid(),
            'password' => bcrypt('password'),
            'status' => 1,
        ]);

        $this->postJson('/api/user/login', [
            'username' => $user->username,
            'password' => 'password',
        ])->assertOk()
            ->assertJsonPath('code', 0);

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_登录后我的页展示账号信息(): void
    {        $user = User::create([
            'username' => 'dailydivine_' . uniqid(),
            'password' => bcrypt('password'),
            'nickname' => '签友',
            'status' => 1,
        ]);

        $this->actingAs($user, 'web')
            ->get('/cmspro/dailydivine/me')
            ->assertOk()
            ->assertSee('签友')
            ->assertSee($user->username)
            ->assertSee('累计起课')
            ->assertSee('今日起课')
            ->assertSee('/cmspro/dailydivine/password')
            ->assertDontSee('账号资料')
            ->assertSee('dd-logout', false);

        $this->actingAs($user, 'web')
            ->get('/cmspro/dailydivine/password')
            ->assertOk()
            ->assertSee('dd-password-form', false)
            ->assertDontSee('dd-bottomnav');

        $this->actingAs($user, 'web')
            ->get('/cmspro/dailydivine/login')
            ->assertRedirect('/cmspro/dailydivine/me');
    }

    public function test_自定义色调输出内联变量并识别浅色底(): void
    {
        $values = [
            'theme' => 'custom',
            'theme_custom_ink' => '#efe7d6',
            'theme_custom_gold' => '#9a7a3f',
            'theme_custom_paper' => '#302b23',
        ];
        foreach ($values as $name => $value) {
            ConfigItem::where('code', 'app_cmspro_dailydivine_' . $name)->update(['value' => $value]);
        }
        cmspro_dailydivine_forget_config_cache();

        $this->get('/cmspro/dailydivine')
            ->assertOk()
            ->assertSee('data-theme="custom"', false)
            ->assertSee('data-tone-light="1"', false)
            ->assertSee('--ink:#efe7d6', false)
            ->assertSee('--gold:#9a7a3f', false)
            ->assertSee('--paper:#302b23', false);
    }

    public function test_用户中心页面可渲染(): void
    {
        $this->get('/user/cmspro/dailydivine/history')->assertStatus(302);
    }
}
