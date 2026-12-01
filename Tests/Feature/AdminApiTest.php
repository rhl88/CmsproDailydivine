<?php

namespace App\Apps\CmsproDailydivine\Tests\Feature;

use App\Apps\CmsproDailydivine\Models\Method;
use App\Apps\CmsproDailydivine\Models\Record;
use App\Apps\CmsproDailydivine\Models\Text;
use App\Apps\CmsproDailydivine\Tests\DailydivineTestCase;
use App\Enums\Status;
use App\Models\AdminRole;
use App\Models\AdminUser;
use App\Models\ConfigItem;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 后台 API：权限、错误码、列表结构与写接口校验
 */
class AdminApiTest extends DailydivineTestCase
{
    private const BASE = '/api/admin/cmspro/dailydivine';

    private AdminUser $super;

    private AdminUser $plain;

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

        $this->super = $this->makeAdmin('super', $role->id);
        $this->plain = $this->makeAdmin('plain', null);
    }

    private function makeAdmin(string $prefix, ?int $roleId): AdminUser
    {
        $admin = AdminUser::create([
            'username' => $prefix . '_' . uniqid(),
            'password' => bcrypt('password'),
            'name' => '测试' . $prefix,
            'status' => 1,
        ]);

        if ($roleId !== null) {
            $admin->roles()->attach($roleId);
        }

        return $admin;
    }

    public function test_未登录访问后台接口返回401(): void
    {
        $this->getJson(self::BASE . '/methods')->assertStatus(401);
    }

    public function test_无权限管理员访问后台接口返回40101(): void
    {
        $response = $this->actingAs($this->plain, 'admin')->getJson(self::BASE . '/methods');

        $response->assertStatus(403);
        $this->assertSame(40101, $response->json('code'));
    }

    public function test_超级管理员读取玩法列表返回统一分页结构(): void
    {
        $response = $this->actingAs($this->super, 'admin')->getJson(self::BASE . '/methods');

        $response->assertOk()->assertJsonPath('code', 0);
        $this->assertCount(8, $response->json('data.items'));
        $this->assertSame(8, $response->json('data.pagination.total'));
        $this->assertIsString($response->json('data.items.0.create_time'));
    }

    public function test_新增玩法必填置空返回40001且不落库(): void
    {
        $before = Method::count();

        $response = $this->actingAs($this->super, 'admin')
            ->postJson(self::BASE . '/methods', ['method_key' => 'tarot', 'name' => '']);

        $this->assertSame(40001, $response->json('code'));
        $this->assertSame($before, Method::count());
    }

    public function test_新增玩法合法空值走默认值(): void
    {
        // 腾出 tarot 标识，验证空可选字段落到默认值
        Method::where('method_key', 'tarot')->delete();

        $response = $this->actingAs($this->super, 'admin')->postJson(self::BASE . '/methods', [
            'method_key' => 'tarot',
            'name' => '塔罗牌测试',
            'daily_free_limit' => '',
            'point_cost' => null,
            'sort' => '',
        ]);

        $response->assertOk()->assertJsonPath('code', 0);

        $method = Method::where('method_key', 'tarot')->firstOrFail();
        $this->assertSame(0, (int) $method->daily_free_limit);
        $this->assertSame(0, (int) $method->point_cost);
        $this->assertSame(0, (int) $method->sort);
        $this->assertSame(1, (int) $method->status);
    }

    public function test_更新玩法必填传空被拦截(): void
    {
        $method = $this->method('qian');

        $response = $this->actingAs($this->super, 'admin')
            ->putJson(self::BASE . '/methods/' . $method->id, ['name' => '']);

        $this->assertSame(40001, $response->json('code'));
        $this->assertNotSame('', (string) $method->fresh()->name);
    }

    public function test_普通表单提交仍返回JSON(): void
    {
        $method = $this->method('qian');

        // 不带 Accept/JSON 头的普通 post，ForceJsonResponse 应保证返回 JSON 且非 3xx
        $response = $this->actingAs($this->super, 'admin')
            ->post(self::BASE . '/methods/' . $method->id . '/status', ['status' => 0]);

        $this->assertLessThan(300, $response->getStatusCode());
        $payload = json_decode((string) $response->getContent(), true);
        $this->assertIsArray($payload);
        $this->assertSame(0, $payload['code']);
        $this->assertSame(0, (int) $method->fresh()->status);
    }

    public function test_新增签文必填置空返回40001且不落库(): void
    {
        $before = Text::count();

        $response = $this->actingAs($this->super, 'admin')
            ->postJson(self::BASE . '/texts', ['method_key' => 'qian', 'code' => '', 'title' => '']);

        $this->assertSame(40001, $response->json('code'));
        $this->assertSame($before, Text::count());
    }

    public function test_新增签文合法空值走默认值(): void
    {
        $response = $this->actingAs($this->super, 'admin')->postJson(self::BASE . '/texts', [
            'method_key' => 'qian',
            'code' => 'qian_test_001',
            'title' => '自动化测试签',
            'sort' => '',
        ]);

        $response->assertOk()->assertJsonPath('code', 0);

        $text = Text::where('method_key', 'qian')->where('code', 'qian_test_001')->firstOrFail();
        $this->assertSame(0, (int) $text->sort);
        $this->assertSame(1, (int) $text->status);
        $this->assertSame('', (string) $text->subtitle);
    }

    public function test_签文库列表与详情可取回(): void
    {
        $response = $this->actingAs($this->super, 'admin')->getJson(self::BASE . '/texts?method_key=qian');

        $response->assertOk()->assertJsonPath('code', 0);
        $this->assertGreaterThan(0, $response->json('data.pagination.total'));

        $text = Text::where('method_key', 'qian')->firstOrFail();
        $detail = $this->actingAs($this->super, 'admin')->getJson(self::BASE . '/texts/' . $text->id);

        $detail->assertOk()->assertJsonPath('code', 0)->assertJsonPath('data.code', $text->code);
    }

    public function test_抽签记录与每日统计返回统一分页结构(): void
    {
        Record::create([
            'user_id' => 0,
            'visitor_id' => 'stats_visitor',
            'method_key' => 'qian',
            'text_code' => 'qian_01',
            'result' => ['title' => '统计用签'],
            'is_free' => 1,
            'point_cost' => 0,
            'ip' => '127.0.0.1',
            'draw_date' => today()->toDateString(),
        ]);

        $records = $this->actingAs($this->super, 'admin')
            ->getJson(self::BASE . '/records?date=' . today()->toDateString());
        $records->assertOk()->assertJsonPath('code', 0);
        $this->assertSame(1, $records->json('data.pagination.total'));

        $stats = $this->actingAs($this->super, 'admin')
            ->getJson(self::BASE . '/stats?date=' . today()->toDateString());
        $stats->assertOk()->assertJsonPath('code', 0);
        $this->assertSame(1, $stats->json('data.pagination.total'));
    }

    public function test_保存设置写回配置项(): void
    {
        $response = $this->actingAs($this->super, 'admin')
            ->postJson(self::BASE . '/settings/save', ['daily_free_limit' => 3]);

        $response->assertOk()->assertJsonPath('code', 0);

        $this->assertSame('3', (string) ConfigItem::where('code', 'app_cmspro_dailydivine_daily_free_limit')->value('value'));
    }

    public function test_保存色调风格并写入配置项(): void
    {
        // 模拟旧版本库缺少 theme 行，保存时应自动补建
        ConfigItem::where('code', 'app_cmspro_dailydivine_theme')->delete();

        $response = $this->actingAs($this->super, 'admin')
            ->postJson(self::BASE . '/settings/save', ['theme' => 'celadon']);

        $response->assertOk()->assertJsonPath('code', 0);
        $this->assertSame('celadon', (string) ConfigItem::where('code', 'app_cmspro_dailydivine_theme')->value('value'));

        cmspro_dailydivine_forget_config_cache();
        $this->assertSame('celadon', (string) cmspro_dailydivine_config('theme', 'ink'));
    }

    public function test_保存色调风格非法值返回40001(): void
    {
        $response = $this->actingAs($this->super, 'admin')
            ->postJson(self::BASE . '/settings/save', ['theme' => 'neon']);

        $this->assertSame(40001, $response->json('code'));
    }

    public function test_积分类型不存在时保存返回40001(): void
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
        ]);

        $response = $this->actingAs($this->super, 'admin')
            ->postJson(self::BASE . '/settings/save', ['point_type_id' => 99]);

        $this->assertSame(40001, $response->json('code'));
    }

    public function test_保存自定义色调写入三色配置(): void
    {
        $response = $this->actingAs($this->super, 'admin')
            ->postJson(self::BASE . '/settings/save', [
                'theme' => 'custom',
                'theme_custom_ink' => '#EFE7D6',
                'theme_custom_gold' => '#9a7a3f',
                'theme_custom_paper' => '#302b23',
            ]);

        $response->assertOk()->assertJsonPath('code', 0);
        $this->assertSame('custom', (string) ConfigItem::where('code', 'app_cmspro_dailydivine_theme')->value('value'));
        $this->assertSame('#EFE7D6', (string) ConfigItem::where('code', 'app_cmspro_dailydivine_theme_custom_ink')->value('value'));
        $this->assertSame('#9a7a3f', (string) ConfigItem::where('code', 'app_cmspro_dailydivine_theme_custom_gold')->value('value'));
    }

    public function test_自定义色调缺少颜色返回40001(): void
    {
        $response = $this->actingAs($this->super, 'admin')
            ->postJson(self::BASE . '/settings/save', ['theme' => 'custom']);

        $this->assertSame(40001, $response->json('code'));
    }

    public function test_自定义色调颜色格式非法返回40001(): void
    {
        $response = $this->actingAs($this->super, 'admin')
            ->postJson(self::BASE . '/settings/save', [
                'theme' => 'custom',
                'theme_custom_ink' => 'red',
                'theme_custom_gold' => '#9a7a3f',
                'theme_custom_paper' => '#302b23',
            ]);

        $this->assertSame(40001, $response->json('code'));
    }

    public function test_保存设置非法值返回40001(): void
    {
        $response = $this->actingAs($this->super, 'admin')
            ->postJson(self::BASE . '/settings/save', ['daily_free_limit' => 500]);

        $this->assertSame(40001, $response->json('code'));
    }
}
