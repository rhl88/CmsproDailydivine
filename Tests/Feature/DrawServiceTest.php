<?php

namespace App\Apps\CmsproDailydivine\Tests\Feature;

use App\Apps\CmsproDailydivine\Models\Record;
use App\Apps\CmsproDailydivine\Services\DrawService;
use App\Apps\CmsproDailydivine\Tests\DailydivineTestCase;
use RuntimeException;

/**
 * 起课调度：限次、每日固定、登录要求
 */
class DrawServiceTest extends DailydivineTestCase
{
    private function service(): DrawService
    {
        return app(DrawService::class);
    }

    public function test_游客首次起课免费并落库(): void
    {
        $method = $this->method('qian');

        $outcome = $this->service()->draw($method, 0, 'visitor_a', '127.0.0.1', ['no' => 3]);

        $this->assertTrue($outcome['is_free']);
        $this->assertSame(0, $outcome['point_cost']);
        $this->assertSame(0, $outcome['quota']['free_left']);
        $this->assertDatabaseCount('app_cmspro_dailydivine_records', 1);
        $this->assertDatabaseHas('app_cmspro_dailydivine_quota_logs', [
            'visitor_id' => 'visitor_a',
            'method_key' => 'qian',
            'free_used' => 1,
        ]);
    }

    public function test_免费次数用完且未登录时拒绝起课(): void
    {
        $method = $this->method('qian');
        $this->service()->draw($method, 0, 'visitor_b', '127.0.0.1');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('登录后可续签');

        $this->service()->draw($method, 0, 'visitor_b', '127.0.0.1');
    }

    public function test_每日固定模式下未用满免费额度时回放同一条签(): void
    {
        // 玩法级免费次数覆盖为 2，保证第二次起课仍在免费额度内
        $method = $this->method('qian');
        $method->daily_free_limit = 2;
        $method->save();

        $first = $this->service()->draw($method, 0, 'visitor_c', '127.0.0.1', ['no' => 7]);
        $second = $this->service()->draw($method, 0, 'visitor_c', '127.0.0.1', ['no' => 7]);

        $this->assertTrue($second['replayed']);
        $this->assertSame($first['result']['code'], $second['result']['code']);
        $this->assertSame(1, Record::count());
        $this->assertSame(1, $second['quota']['free_used']);
    }

    public function test_不同游客各自拥有独立免费额度(): void
    {
        $method = $this->method('qian');

        $a = $this->service()->draw($method, 0, 'visitor_d1', '127.0.0.1');
        $b = $this->service()->draw($method, 0, 'visitor_d2', '127.0.0.1');

        $this->assertTrue($a['is_free']);
        $this->assertTrue($b['is_free']);
        $this->assertSame(2, Record::count());
    }

    public function test_不同玩法各自计次互不挤占(): void
    {
        $this->service()->draw($this->method('qian'), 0, 'visitor_e', '127.0.0.1');
        $second = $this->service()->draw($this->method('tarot'), 0, 'visitor_e', '127.0.0.1', ['count' => 1]);

        $this->assertTrue($second['is_free']);
        $this->assertDatabaseHas('app_cmspro_dailydivine_quota_logs', [
            'visitor_id' => 'visitor_e', 'method_key' => 'qian', 'free_used' => 1,
        ]);
        $this->assertDatabaseHas('app_cmspro_dailydivine_quota_logs', [
            'visitor_id' => 'visitor_e', 'method_key' => 'tarot', 'free_used' => 1,
        ]);
    }

    public function test_超出免费次数且积分应用不可用时先算后扣不落库(): void
    {
        // 全局免费次数改为 0，使登录用户直接走付费分支
        \App\Models\ConfigItem::where('code', 'app_cmspro_dailydivine_daily_free_limit')
            ->update(['value' => '0']);
        cmspro_dailydivine_forget_config_cache();

        try {
            $this->service()->draw($this->method('qian'), 1, 'visitor_f', '127.0.0.1');
            $this->fail('积分应用不可用时应抛出异常');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('积分应用未启用', $e->getMessage());
        }

        $this->assertDatabaseCount('app_cmspro_dailydivine_records', 0);
        $this->assertDatabaseCount('app_cmspro_dailydivine_quota_logs', 0);
    }
}
