<?php

namespace App\Apps\CmsproDailydivine\Tests\Feature;

use App\Apps\CmsproDailydivine\Models\Record;
use App\Apps\CmsproDailydivine\Tests\DailydivineTestCase;
use App\Apps\CmsproSso\Controllers\HomeApi\AuthController as SsoAuthController;
use App\Enums\AppStatus;
use App\Models\AppModel;
use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * 前台公开 API
 */
class DivineApiTest extends DailydivineTestCase
{
    public function test_玩法列表返回八种玩法与额度(): void
    {
        $response = $this->getJson('/api/cmspro/dailydivine/methods');

        $response->assertOk()->assertJsonPath('code', 0);
        $methods = $response->json('data.methods');

        $this->assertCount(8, $methods);
        $this->assertArrayHasKey('quota', $methods[0]);
        $this->assertArrayHasKey('free_left', $methods[0]['quota']);
    }

    public function test_起课接口返回签文并写入记录(): void
    {
        $response = $this->postJson('/api/cmspro/dailydivine/draw', [
            'method_key' => 'qian',
            'no' => 6,
        ]);

        $response->assertOk()->assertJsonPath('code', 0);

        $this->assertNotEmpty($response->json('data.result.title'));
        $this->assertNotEmpty($response->json('data.record_id'));
        $this->assertDatabaseCount('app_cmspro_dailydivine_records', 1);
    }

    public function test_免费额度用尽后起课返回登录提示(): void
    {
        $this->postJson('/api/cmspro/dailydivine/draw', ['method_key' => 'qian'])->assertJsonPath('code', 0);

        $second = $this->postJson('/api/cmspro/dailydivine/draw', ['method_key' => 'qian']);

        $this->assertSame(40001, $second->json('code'));
        $this->assertStringContainsString('登录', (string) $second->json('message'));
    }

    public function test_未知玩法返回错误码(): void
    {
        $response = $this->postJson('/api/cmspro/dailydivine/draw', ['method_key' => 'not-exists']);

        $this->assertSame(40401, $response->json('code'));
    }

    public function test_访客只能查看自己的记录(): void
    {
        $record = Record::create([
            'user_id' => 0,
            'visitor_id' => 'owner_visitor',
            'method_key' => 'qian',
            'text_code' => 'qian_01',
            'result' => ['title' => '测试签'],
            'is_free' => 1,
            'point_cost' => 0,
            'ip' => '127.0.0.1',
            'draw_date' => today()->toDateString(),
        ]);

        $own = $this->withHeader('X-Visitor-Id', 'owner_visitor')
            ->getJson('/api/cmspro/dailydivine/result/' . $record->id);
        $own->assertOk()->assertJsonPath('code', 0);

        $other = $this->withHeader('X-Visitor-Id', 'other_visitor')
            ->getJson('/api/cmspro/dailydivine/result/' . $record->id);
        $this->assertSame(40301, $other->json('code'));
    }

    public function test_额度查询接口返回今日剩余次数(): void
    {
        $response = $this->getJson('/api/cmspro/dailydivine/quota/zhouyi');

        $response->assertOk()->assertJsonPath('code', 0)->assertJsonPath('data.method_key', 'zhouyi');
        $this->assertSame(1, $response->json('data.quota.free_left'));
    }

    public function test_未安装统一登录时手机注册返回依赖提示(): void
    {
        $response = $this->postJson('/api/cmspro/dailydivine/auth/register/phone', [
            'phone' => '13800138000',
            'code' => '123456',
            'password' => 'secret123',
        ]);

        $response->assertOk()
            ->assertJsonPath('code', 40001)
            ->assertJsonPath('message', '统一登录应用未安装或未启用，暂时无法注册');
    }

    public function test_手机注册校验手机号与验证码格式(): void
    {
        $response = $this->postJson('/api/cmspro/dailydivine/auth/register/phone', [
            'phone' => '1380013800',
            'code' => '123',
            'password' => 'secret123',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('code', 40201)
            ->assertJsonPath('data.phone.0', '手机号格式不正确')
            ->assertJsonPath('data.code.0', '手机验证码必须是 6 位');
    }

    public function test_已注册手机号再次注册返回提示(): void
    {
        User::create([
            'username' => 'phone_' . uniqid(),
            'phone' => '13800138001',
            'password' => bcrypt('password'),
            'status' => 1,
        ]);

        $response = $this->postJson('/api/cmspro/dailydivine/auth/register/phone', [
            'phone' => '13800138001',
            'code' => '123456',
            'password' => 'secret123',
        ]);

        $response->assertOk()
            ->assertJsonPath('code', 40001)
            ->assertJsonPath('message', '该手机号已注册，请直接登录');
    }

    public function test_已注册邮箱再次注册返回提示(): void
    {
        User::create([
            'username' => 'mail_' . uniqid(),
            'email' => 'taken@example.com',
            'password' => bcrypt('password'),
            'status' => 1,
        ]);

        $response = $this->postJson('/api/cmspro/dailydivine/auth/register/email', [
            'email' => 'taken@example.com',
            'code' => '123456',
            'password' => 'secret123',
        ]);

        $response->assertOk()
            ->assertJsonPath('code', 40001)
            ->assertJsonPath('message', '该邮箱已注册，请直接登录');
    }

    public function test_手机注册调用统一登录建号并写入密码(): void
    {
        $this->enableSso();

        $fake = new class {
            public $user;

            public function phoneLogin($request)
            {
                $this->user = User::create([
                    'username' => 'sso_phone_' . uniqid(),
                    'phone' => $request->input('phone'),
                    'password' => bcrypt('random_phone_password'),
                    'status' => 1,
                ]);
                Auth::guard('web')->login($this->user);

                return response()->json(['code' => 0, 'message' => '登录成功', 'data' => ['is_new' => true]]);
            }
        };

        app()->instance(SsoAuthController::class, $fake);

        try {
            $response = $this->postJson('/api/cmspro/dailydivine/auth/register/phone', [
                'phone' => '13800138002',
                'code' => '123456',
                'password' => 'secret123',
            ]);

            $response->assertOk()->assertJsonPath('code', 0)->assertJsonPath('message', '注册成功');
            $this->assertNotNull($fake->user);
            $this->assertTrue(Hash::check('secret123', $fake->user->fresh()->password));
        } finally {
            app()->forgetInstance(SsoAuthController::class);
        }
    }

    public function test_邮箱注册调用统一登录建号并写入密码(): void
    {
        $this->enableSso();

        $fake = new class {
            public $user;

            public function emailLogin($request)
            {
                $this->user = User::create([
                    'username' => 'sso_mail_' . uniqid(),
                    'email' => $request->input('email'),
                    'password' => bcrypt('random_email_password'),
                    'status' => 1,
                ]);
                Auth::guard('web')->login($this->user);

                return response()->json(['code' => 0, 'message' => '登录成功', 'data' => ['is_new' => true]]);
            }
        };

        app()->instance(SsoAuthController::class, $fake);

        try {
            $response = $this->postJson('/api/cmspro/dailydivine/auth/register/email', [
                'email' => 'new@example.com',
                'code' => '123456',
                'password' => 'secret123',
            ]);

            $response->assertOk()->assertJsonPath('code', 0)->assertJsonPath('message', '注册成功');
            $this->assertNotNull($fake->user);
            $this->assertTrue(Hash::check('secret123', $fake->user->fresh()->password));
        } finally {
            app()->forgetInstance(SsoAuthController::class);
        }
    }

    public function test_修改密码需要登录(): void
    {
        $this->putJson('/api/cmspro/dailydivine/auth/password', [
            'old_password' => 'password',
            'password' => 'newsecret',
            'password_confirmation' => 'newsecret',
        ])->assertStatus(401)->assertJsonPath('code', 40003);
    }

    public function test_修改密码校验原密码并写入新密码(): void
    {
        $user = User::create([
            'username' => 'pwd_' . uniqid(),
            'password' => bcrypt('password'),
            'status' => 1,
        ]);

        $this->actingAs($user, 'web')
            ->putJson('/api/cmspro/dailydivine/auth/password', [
                'old_password' => 'password',
                'password' => 'newsecret',
                'password_confirmation' => 'newsecret',
            ])
            ->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('message', '密码修改成功');

        $this->assertTrue(Hash::check('newsecret', $user->fresh()->password));
    }

    public function test_修改密码原密码错误返回40001(): void
    {
        $user = User::create([
            'username' => 'pwd_wrong_' . uniqid(),
            'password' => bcrypt('password'),
            'status' => 1,
        ]);

        $this->actingAs($user, 'web')
            ->putJson('/api/cmspro/dailydivine/auth/password', [
                'old_password' => 'wrong-password',
                'password' => 'newsecret',
                'password_confirmation' => 'newsecret',
            ])
            ->assertOk()
            ->assertJsonPath('code', 40001)
            ->assertJsonPath('message', '原密码错误');
    }

    private function enableSso(): void
    {
        AppModel::create([
            'app_id' => 'cmspro.sso',
            'name' => '统一登录',
            'version' => '2.11.0',
            'status' => AppStatus::ENABLED,
        ]);

        $group = ConfigGroup::create([
            'name' => '统一登录',
            'code' => 'app_cmspro_sso',
            'app_id' => 'cmspro.sso',
            'status' => \App\Enums\Status::ENABLED,
        ]);

        foreach (['phone', 'email'] as $channel) {
            ConfigItem::create([
                'group_id' => $group->id,
                'name' => $channel . ' 验证码登录',
                'code' => 'app_cmspro_sso_' . $channel . '_login_enabled',
                'value' => '1',
                'type' => 'switch',
            ]);
        }
    }
}
